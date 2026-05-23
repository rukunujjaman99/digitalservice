/* SoftBiz — front-end interactions */
(function () {
  // Mobile nav
  var t = document.querySelector('.nav-toggle');
  if (t) t.addEventListener('click', function () {
    document.querySelector('.nav-links').classList.toggle('open');
  });

  // Sidebar (dashboard mobile)
  var st = document.getElementById('sideToggle');
  if (st) st.addEventListener('click', function () {
    document.querySelector('.side').classList.toggle('open');
  });

  // Copy-to-clipboard buttons
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var sel = btn.getAttribute('data-copy');
      var el = document.querySelector(sel);
      if (!el) return;
      el.select();
      navigator.clipboard.writeText(el.value).then(function () {
        var old = btn.textContent;
        btn.textContent = 'Copied!';
        setTimeout(function () { btn.textContent = old; }, 1500);
      });
    });
  });

  // Animated counters
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = parseFloat(el.getAttribute('data-count')) || 0;
    var start = null, dur = 1200;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / dur, 1);
      el.textContent = Math.floor(p * target).toLocaleString();
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = target.toLocaleString();
    }
    requestAnimationFrame(step);
  });

  // Generic AJAX form helper (progressive enhancement)
  window.ajaxForm = function (formSel, onDone) {
    var f = document.querySelector(formSel);
    if (!f) return;
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      fetch(f.action, { method: 'POST', body: new FormData(f) })
        .then(function (r) { return r.json(); })
        .then(onDone)
        .catch(function () { alert('Request failed. Try again.'); });
    });
  };
})();
