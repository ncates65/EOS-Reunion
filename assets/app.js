// Live totals on the multi-event registration form.
// Adults are charged the event price; under-18 guests are always $0.
(function () {
  var form = document.getElementById('reg-form');
  if (!form) return;
  var totalEl = document.getElementById('grand-total');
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
  }
  form.addEventListener('input', recalc);
  recalc();
})();
