/* SoftBiz v2 — interactive enhancements
 * Hero slider, testimonial slider, FAQ accordion (native <details>),
 * scroll reveal, lightbox.
 */
(function () {
  'use strict';

  /* ---------- Hero slider ---------- */
  function initSlider(root, opts) {
    var slides = root.querySelectorAll('.hero-slide');
    var dotsBox = root.querySelector('.dots');
    var prev = root.querySelector('.arr-prev');
    var next = root.querySelector('.arr-next');
    if (slides.length < 2) return;
    var idx = 0, timer = null;
    var dots = [];
    for (var i = 0; i < slides.length; i++) {
      (function (n) {
        var b = document.createElement('button');
        b.type = 'button';
        b.setAttribute('aria-label', 'Slide ' + (n + 1));
        b.addEventListener('click', function () { go(n); reset(); });
        dotsBox.appendChild(b);
        dots.push(b);
      })(i);
    }
    function go(n) {
      slides[idx].classList.remove('active');
      dots[idx].classList.remove('active');
      idx = (n + slides.length) % slides.length;
      slides[idx].classList.add('active');
      dots[idx].classList.add('active');
    }
    function reset() {
      clearInterval(timer);
      timer = setInterval(function () { go(idx + 1); }, opts.interval || 6000);
    }
    prev && prev.addEventListener('click', function () { go(idx - 1); reset(); });
    next && next.addEventListener('click', function () { go(idx + 1); reset(); });
    slides[0].classList.add('active');
    dots[0].classList.add('active');
    reset();
    // Pause on hover
    root.addEventListener('mouseenter', function () { clearInterval(timer); });
    root.addEventListener('mouseleave', reset);
  }
  document.querySelectorAll('.hero-slider').forEach(function (s) {
    initSlider(s, { interval: 6000 });
  });

  /* ---------- Testimonial slider (horizontal track) ---------- */
  document.querySelectorAll('.testi-slider').forEach(function (s) {
    var track = s.querySelector('.testi-track');
    var cards = track.querySelectorAll('.testi-card');
    var dotsBox = s.querySelector('.dots');
    if (cards.length < 2) return;
    var idx = 0, timer = null;
    var dots = [];
    for (var i = 0; i < cards.length; i++) {
      (function (n) {
        var b = document.createElement('button');
        b.type = 'button';
        b.addEventListener('click', function () { go(n); reset(); });
        dotsBox.appendChild(b);
        dots.push(b);
      })(i);
    }
    function go(n) {
      idx = (n + cards.length) % cards.length;
      track.style.transform = 'translateX(' + (-idx * 100) + '%)';
      dots.forEach(function (d, i) { d.classList.toggle('active', i === idx); });
    }
    function reset() {
      clearInterval(timer);
      timer = setInterval(function () { go(idx + 1); }, 5500);
    }
    dots[0].classList.add('active');
    reset();
    s.addEventListener('mouseenter', function () { clearInterval(timer); });
    s.addEventListener('mouseleave', reset);
  });

  /* ---------- Scroll reveal ---------- */
  if ('IntersectionObserver' in window) {
    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('in');
          obs.unobserve(en.target);
        }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach(function (el) { obs.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
  }

  /* ---------- Counters (data-count) ---------- */
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (target === 0) return;
    var dur = 1400, start = null;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min(1, (ts - start) / dur);
      el.textContent = Math.floor(p * target).toLocaleString();
      if (p < 1) requestAnimationFrame(step);
    }
    var io = new IntersectionObserver(function (e) {
      if (e[0].isIntersecting) { requestAnimationFrame(step); io.disconnect(); }
    });
    io.observe(el);
  });

  /* ---------- FAQ accordion: close siblings on open ---------- */
  document.querySelectorAll('.acc-group').forEach(function (group) {
    var accs = group.querySelectorAll('details.acc');
    accs.forEach(function (d) {
      d.addEventListener('toggle', function () {
        if (d.open) {
          accs.forEach(function (other) { if (other !== d) other.open = false; });
        }
      });
    });
  });

  /* ---------- Lightbox ---------- */
  var lb = document.getElementById('lightbox');
  if (lb) {
    var lbImg = lb.querySelector('img');
    document.querySelectorAll('[data-lightbox]').forEach(function (el) {
      el.addEventListener('click', function () {
        lbImg.src = el.getAttribute('data-lightbox') || el.src;
        lb.classList.add('open');
      });
    });
    lb.addEventListener('click', function () { lb.classList.remove('open'); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') lb.classList.remove('open');
    });
  }
})();
