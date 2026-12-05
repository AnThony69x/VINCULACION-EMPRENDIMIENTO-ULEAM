// [pestanas]: muestra un panel a la vez; la pestaña elegida queda en la dirección (#slug). Sin JS se ven todos.
(function () {
  var caja = document.querySelector('.pes');
  if (!caja) return;
  var tabs = Array.prototype.slice.call(caja.querySelectorAll('.pes-tabs [role=tab]'));
  var paneles = tabs.map(function (t) { return document.getElementById(t.getAttribute('aria-controls')); });
  var ver = function (i) {
    tabs.forEach(function (t, k) { t.setAttribute('aria-selected', k === i); t.tabIndex = k === i ? 0 : -1; paneles[k].hidden = k !== i; });
    var fila = tabs[i].parentNode; // en móvil las pestañas se deslizan: la elegida queda a la vista
    fila.scrollLeft = tabs[i].offsetLeft - fila.offsetLeft - 8;
  };
  var delHash = function () { var h = location.hash.slice(1); for (var i = 0; i < paneles.length; i++) if (paneles[i].id === h) return i; return -1; };
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { ver(i); history.replaceState(null, '', '#' + paneles[i].id); });
    t.addEventListener('keydown', function (e) {
      var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (!d) return;
      e.preventDefault();
      var k = (i + d + tabs.length) % tabs.length;
      tabs[k].focus();
      tabs[k].click();
    });
  });
  window.addEventListener('hashchange', function () { var i = delHash(); if (i > -1) ver(i); });
  ver(Math.max(0, delHash()));
})();
