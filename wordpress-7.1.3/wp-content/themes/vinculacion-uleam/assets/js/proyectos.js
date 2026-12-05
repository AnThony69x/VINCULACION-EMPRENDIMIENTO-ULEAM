// Cada lista plegable de archivos muestra cuántos tiene, como las de proyectos y convenios.
(function () {
  document.querySelectorAll('.obj-sec details').forEach(function (d) {
    var s = d.querySelector('summary'), n = d.querySelectorAll('li.fila-arch:not(.pendiente)').length, p = d.querySelectorAll('li.fila-arch.pendiente').length;
    if (!s || s.querySelector('em') || !(n + p)) return;
    var e = document.createElement('em');
    e.textContent = n ? n + (n === 1 ? ' archivo' : ' archivos') : 'Pendiente';
    s.appendChild(e);
  });
})();
// Buscador de las listas de proyectos por año (.proyectos): filtra al escribir y abre los años con coincidencias.
(function () {
  var sec = document.querySelector('.proyectos');
  if (!sec) return;
  var anios = Array.prototype.slice.call(sec.querySelectorAll('details'));
  if (!anios.length) return;
  var limpio = function (s) { return s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };
  var abiertos = anios.map(function (d) { return d.open; });
  var que = sec.classList.contains('convenios') ? 'convenio' : 'proyecto'; // la misma lista sirve para convenios
  var caja = document.createElement('div');
  caja.className = 'proy-buscar';
  caja.innerHTML = '<label><span class="sr">Buscar ' + que + ' por nombre</span><input type="search" placeholder="Buscar ' + que + ' por nombre…"></label><p aria-live="polite"></p>';
  anios[0].parentNode.insertBefore(caja, anios[0]);
  var aviso = caja.querySelector('p'), texto = caja.querySelector('input'), sede = null;
  // Filtro por sede: solo si las filas la indican ("… · Sede X"); las opciones salen del propio contenido.
  var sedes = [];
  sec.querySelectorAll('li em').forEach(function (e) { var m = e.textContent.match(/Sede (.+)$/); if (m && sedes.indexOf(m[1]) < 0) sedes.push(m[1]); });
  if (sedes.length) {
    var l = document.createElement('label');
    l.className = 'proy-sede';
    l.innerHTML = '<span class="sr">Filtrar por sede</span><select><option value="">Todas las sedes</option></select>';
    sede = l.querySelector('select');
    sedes.forEach(function (n) { var o = document.createElement('option'); o.value = 'sede ' + n; o.textContent = 'Sede ' + n; sede.appendChild(o); });
    caja.insertBefore(l, aviso);
  }
  var filtrar = function () {
    var q = limpio(texto.value.trim()), s = sede ? limpio(sede.value) : '', activo = q || s, total = 0;
    anios.forEach(function (d, i) {
      var n = 0;
      d.querySelectorAll('li').forEach(function (li) {
        var t = limpio(li.textContent), si = (!q || t.indexOf(q) > -1) && (!s || t.slice(-s.length) === s);
        li.hidden = !si;
        if (si) n++;
      });
      d.hidden = !n;
      d.open = activo ? !!q && n > 0 : abiertos[i];
      total += n;
    });
    aviso.textContent = !activo ? '' : total ? total + (total === 1 ? ' resultado' : ' resultados') : 'Ningún ' + que + ' coincide con la búsqueda.';
  };
  texto.addEventListener('input', filtrar);
  if (sede) sede.addEventListener('change', filtrar);
})();
