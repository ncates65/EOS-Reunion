// E. O. Smith Reunion — small site-wide helpers.
(function () {
  // Mobile hamburger menu.
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // "Download Venmo" link: point phones at their app store.
  var dl = document.getElementById('venmo-download');
  if (dl) {
    var ua = navigator.userAgent || '';
    if (/iPhone|iPad|iPod/i.test(ua)) {
      dl.href = 'https://apps.apple.com/us/app/venmo/id351727428';
    } else if (/Android/i.test(ua)) {
      dl.href = 'https://play.google.com/store/apps/details?id=com.venmo';
    }
  }

  // Registration form: live totals, button label, guest-count rule.
  // Adults are charged the event price; under-18 guests are always $0.
  var form = document.getElementById('reg-form');
  if (!form) return;
  var totalEl = document.getElementById('grand-total');
  var submitBtn = document.getElementById('reg-submit');
  var passField = document.getElementById('new-password');
  var errBox = document.getElementById('reg-client-error');

  function guestError() {
    var msg = '';
    form.querySelectorAll('[data-price]').forEach(function (box) {
      var adults = box.querySelector('.adults');
      var under = box.querySelector('.under18');
      var a = adults ? parseInt(adults.value, 10) || 0 : 0;
      var u = under ? parseInt(under.value, 10) || 0 : 0;
      if (u > 0 && a === 0) {
        var t = box.querySelector('h3');
        msg = 'Under-18 guests need at least one adult with them — please add an adult for "' +
              (t ? t.textContent.trim() : 'that event') + '".';
      }
    });
    return msg;
  }

  function recalc() {
    var total = 0;
    form.querySelectorAll('[data-price]').forEach(function (box) {
      var price = parseInt(box.getAttribute('data-price'), 10) || 0;
      var adults = box.querySelector('.adults');
      var n = adults ? parseInt(adults.value, 10) || 0 : 0;
      var line = box.querySelector('.line-total');
      if (line) line.textContent = '$' + (n * price / 100).toFixed(2);
      total += n * price;
    });
    if (totalEl) totalEl.textContent = '$' + (total / 100).toFixed(2);
    if (submitBtn && passField) {
      submitBtn.textContent = passField.value.length > 0 ? 'Register and Sign Up' : 'Register';
    }
  }
  form.addEventListener('input', recalc);
  form.addEventListener('submit', function (ev) {
    var msg = guestError();
    if (msg) {
      ev.preventDefault();
      if (errBox) { errBox.textContent = msg; errBox.style.display = 'block'; }
      window.scrollTo(0, 0);
    }
  });
  recalc();
})();
