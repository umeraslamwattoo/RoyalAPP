/*!
 * Royal X Casino Guide – front-end behaviour
 * Loaded with "defer": runs after HTML is parsed, never blocks rendering.
 * No dependencies.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------------------------------------------------------
   * Mobile menu drawer
   * ------------------------------------------------------- */
  function initDrawer() {
    var drawer = document.getElementById('mobile-drawer');
    var openBtn = document.getElementById('menu-open');
    if (!drawer || !openBtn) return;
    var closeBtn = drawer.querySelector('.drawer-close');

    function setOpen(isOpen) {
      drawer.classList.toggle('open', isOpen);
      drawer.setAttribute('aria-hidden', String(!isOpen));
      openBtn.setAttribute('aria-expanded', String(isOpen));
      document.body.classList.toggle('no-scroll', isOpen);
      (isOpen ? closeBtn : openBtn).focus();
    }

    openBtn.addEventListener('click', function () { setOpen(true); });
    closeBtn.addEventListener('click', function () { setOpen(false); });
    drawer.addEventListener('click', function (e) { if (e.target === drawer) setOpen(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && drawer.classList.contains('open')) setOpen(false);
    });
    // Close the drawer if the screen is resized to desktop width while it is open
    window.matchMedia('(min-width: 1025px)').addEventListener('change', function (mq) {
      if (mq.matches && drawer.classList.contains('open')) setOpen(false);
    });
  }

  /* ---------------------------------------------------------
   * Screenshot slider – infinite, centre-mode carousel
   *
   * Swiping/snapping is native CSS scroll-snap (smooth, GPU-driven).
   * For the endless loop, JS puts one copy of the slide set on each
   * side:  [copies] [real slides] [copies]
   * Whenever the slider comes to rest on a copy, it silently jumps
   * to the identical real slide, so the user never reaches an end.
   * ------------------------------------------------------- */
  function initSlider(root) {
    var track = root.querySelector('.slider-track');
    var originals = Array.prototype.slice.call(track.querySelectorAll('.slide'));
    var prev = root.querySelector('.slider-prev');
    var next = root.querySelector('.slider-next');
    var dotsWrap = root.querySelector('.slider-dots');
    var n = originals.length;
    if (!n) return;

    // --- Build copies before and after the real slides -----------------
    function makeCopy(slide) {
      var c = slide.cloneNode(true);
      c.classList.add('is-clone');
      c.setAttribute('aria-hidden', 'true');   // screen readers / SEO see each image once
      c.setAttribute('inert', '');
      c.removeAttribute('aria-roledescription');
      c.removeAttribute('role');
      c.removeAttribute('aria-label');
      return c;
    }
    var before = document.createDocumentFragment();
    var after = document.createDocumentFragment();
    originals.forEach(function (s) { before.appendChild(makeCopy(s)); after.appendChild(makeCopy(s)); });
    track.insertBefore(before, originals[0]);
    track.appendChild(after);

    // all = copies(0..n-1) · real(n..2n-1) · copies(2n..3n-1); all[k] shows image k % n
    var all = Array.prototype.slice.call(track.querySelectorAll('.slide'));
    var active = -1;
    var ticking = false;
    var settleTimer = 0;

    // --- Dots (one per real slide) -------------------------------------
    var dots = originals.map(function (_, i) {
      var dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'slider-dot';
      dot.setAttribute('aria-label', 'Show screenshot ' + (i + 1));
      dot.addEventListener('click', function () { normalise(); goTo(n + i); });
      dotsWrap.appendChild(dot);
      return dot;
    });

    function leftFor(k) {
      var s = all[k];
      return s.offsetLeft - (track.clientWidth - s.offsetWidth) / 2;
    }

    function jumpTo(left) {
      // Instant move with no scroll animation and no scale/opacity transition
      root.classList.add('no-anim');
      track.style.scrollBehavior = 'auto';
      void track.offsetWidth;               // apply 'auto' now, otherwise the browser may still animate
      track.scrollLeft = left;
      track.style.scrollBehavior = '';
      void track.offsetWidth;               // flush styles before transitions come back
      root.classList.remove('no-anim');
    }

    function goTo(k, instant) {
      k = Math.max(0, Math.min(all.length - 1, k));
      setActive(k);
      if (instant || reduceMotion) jumpTo(leftFor(k));
      else track.scrollTo({ left: leftFor(k), behavior: 'smooth' });
    }

    function setActive(k) {
      if (k === active) return;
      active = k;
      all.forEach(function (s, i) { s.classList.toggle('is-active', i === k); });
      var real = k % n;
      dots.forEach(function (d, i) {
        if (i === real) d.setAttribute('aria-current', 'true');
        else d.removeAttribute('aria-current');
      });
    }

    // Slide closest to the centre of the track
    function nearest() {
      var centre = track.scrollLeft + track.clientWidth / 2;
      var best = 0, bestDist = Infinity;
      all.forEach(function (s, i) {
        var d = Math.abs(s.offsetLeft + s.offsetWidth / 2 - centre);
        if (d < bestDist) { bestDist = d; best = i; }
      });
      return best;
    }

    // If we are on a copy, move to the matching real slide at the exact same
    // visual position (content is identical, so the jump is invisible)
    function normalise() {
      var k = nearest();
      if (k >= n && k < 2 * n) return;
      var target = k < n ? k + n : k - n;
      var delta = all[target].offsetLeft - all[k].offsetLeft;
      active = -1;
      setActive(target);
      jumpTo(track.scrollLeft + delta);
    }

    function onScroll() {
      if (!ticking) {
        ticking = true;
        requestAnimationFrame(function () { ticking = false; setActive(nearest()); });
      }
      // Fallback "scroll finished" for browsers without the scrollend event
      clearTimeout(settleTimer);
      settleTimer = setTimeout(normalise, 150);
    }

    track.addEventListener('scroll', onScroll, { passive: true });
    track.addEventListener('scrollend', function () { clearTimeout(settleTimer); normalise(); }, { passive: true });

    // Re-centre on width changes only (mobile address bar show/hide changes height, not width)
    var lastWidth = window.innerWidth;
    window.addEventListener('resize', function () {
      if (window.innerWidth !== lastWidth) { lastWidth = window.innerWidth; goTo(active, true); }
    }, { passive: true });

    function step(dir) { normalise(); goTo(active + dir); }
    prev.addEventListener('click', function () { step(-1); });
    next.addEventListener('click', function () { step(1); });
    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); step(-1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); step(1); }
    });

    // Start on the middle real slide (or data-start="n", 1-based)
    var start = parseInt(root.getAttribute('data-start'), 10);
    goTo(n + (isNaN(start) ? Math.floor(n / 2) : Math.max(0, Math.min(n - 1, start - 1))), true);
    root.classList.add('is-ready');
  }

  /* ---------------------------------------------------------
   * Contact form (front-end only)
   * Validates the fields, then opens the visitor's email app with
   * the message filled in. Swap for a real backend by giving the
   * <form> an action/method and removing data-mailto.
   * ------------------------------------------------------- */
  function initContactForm(form) {
    var to = form.getAttribute('data-mailto');
    var status = form.querySelector('.form-status');

    form.addEventListener('submit', function (e) {
      if (!to) return;                      // a real backend is configured – let it submit
      e.preventDefault();

      if (!form.checkValidity()) {
        var firstBad = form.querySelector(':invalid');
        status.textContent = 'Please enter a valid email and a message.';
        if (firstBad) firstBad.focus();
        return;
      }

      var v = function (name) { return (form.elements[name].value || '').trim(); };
      var subject = v('subject') || 'Message from Royal X Casino Guide website';
      var body = v('message') + '\n\n—\nName: ' + (v('name') || '-') + '\nEmail: ' + v('email');

      window.location.href = 'mailto:' + to +
        '?subject=' + encodeURIComponent(subject) +
        '&body=' + encodeURIComponent(body);
      status.textContent = 'Your email app should open with the message ready to send.';
    });
  }

  /* ---------------------------------------------------------
   * Local preview: a page opened from disk inside XAMPP's htdocs
   * (file://) is reopened through Apache so PHP pages work.
   * ------------------------------------------------------- */
  function fixLocalLinks() {
    var htdocs = location.protocol === 'file:' && location.pathname.match(/\/xampp\/htdocs\/(.*?)(index\.html)?$/i);
    if (htdocs) location.replace('http://localhost/' + htdocs[1] + location.hash);
  }

  /* ---------------------------------------------------------
   * Blog comments: "Reply" fills the parent id and moves focus to the form
   * ------------------------------------------------------- */
  function initCommentReply(form) {
    var parent = form.elements.parent_id;
    var title = document.getElementById('reply-title');
    var cancel = document.getElementById('cancel-reply');
    var defaultTitle = title.textContent;

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-reply]');
      if (!btn) return;
      parent.value = btn.getAttribute('data-reply');
      title.textContent = 'Reply to ' + btn.getAttribute('data-name');
      cancel.hidden = false;
      form.elements.body.focus();
    });
    cancel.addEventListener('click', function () {
      parent.value = '';
      title.textContent = defaultTitle;
      cancel.hidden = true;
    });
  }

  fixLocalLinks();
  initDrawer();
  Array.prototype.forEach.call(document.querySelectorAll('form[data-mailto]'), initContactForm);
  Array.prototype.forEach.call(document.querySelectorAll('[data-slider]'), initSlider);
  var commentForm = document.getElementById('comment-form');
  if (commentForm) initCommentReply(commentForm);
})();
