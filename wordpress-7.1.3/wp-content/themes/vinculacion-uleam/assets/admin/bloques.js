// Bloques automáticos en el editor (inc/editor-bloques.php): vista real del contenido y controles en lugar de [código].
(function (wp, D) {
  var el = wp.element.createElement, Fragment = wp.element.Fragment, C = wp.components, BE = wp.blockEditor;
  var Vista = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

  // La vista previa necesita el bloque registrado también aquí; no aparece en el insertador ni se guarda nunca.
  wp.blocks.registerBlockType('uleam/vista', { apiVersion: 3, title: 'Vista previa', category: 'uleam', attributes: { codigo: { type: 'string', default: '' } }, supports: { inserter: false }, edit: function () { return null; }, save: function () { return null; } });

  function leer(texto) {
    var m = /^\s*\[([a-z]+)\b[^\[\]]*\]\s*$/.exec(texto || '');
    if (!m || !D.nombres[m[1]]) return null;
    var s = wp.shortcode.next(m[1], texto);
    return s ? { tag: m[1], a: s.shortcode.attrs.named } : null;
  }
  function escribir(tag, a) {
    return '[' + tag + Object.keys(a).filter(function (k) { return String(a[k]) !== ''; }).map(function (k) {
      return ' ' + k + '="' + String(a[k]).replace(/["\[\]]/g, '') + '"';
    }).join('') + ']';
  }
  function lista(v) { return v ? String(v).split(',').map(function (x) { return x.trim(); }) : []; }

  function casillas(titulo, opciones, valor, cambiar) {
    var marcadas = lista(valor);
    return el('fieldset', null, el('legend', null, titulo), opciones.map(function (o) {
      return el(C.CheckboxControl, { key: o.value, label: o.label, checked: marcadas.indexOf(o.value) > -1, onChange: function (si) {
        cambiar(si ? marcadas.concat(o.value).join(',') : marcadas.filter(function (x) { return x !== o.value; }).join(','));
      } });
    }));
  }
  function elegir(titulo, opciones, valor, cambiar, vacio) {
    return el(C.SelectControl, { label: titulo, value: valor || '', options: [{ value: '', label: vacio }].concat(opciones), onChange: cambiar });
  }
  function texto(titulo, valor, cambiar, ayuda) {
    return el(C.TextControl, { label: titulo, value: valor || '', onChange: cambiar, help: ayuda });
  }

  // Pestañas: lista ordenable de páginas, cada una con su icono.
  function pestanas(a, poner) {
    var pags = lista(a.paginas), ics = lista(a.iconos);
    function guardar(p, i) { poner({ paginas: p.join(','), iconos: i.join(',') }); }
    function mover(n, d) {
      var p = pags.slice(), i = p.map(function (_, k) { return ics[k] || ''; });
      p.splice(n + d, 0, p.splice(n, 1)[0]); i.splice(n + d, 0, i.splice(n, 1)[0]); guardar(p, i);
    }
    return el(Fragment, null, pags.map(function (slug, n) {
      return el('div', { key: slug + n, className: 'uleam-pestana' },
        el('strong', null, 'Pestaña ' + (n + 1)),
        elegir('Página', D.paginas, slug, function (v) { var p = pags.slice(); p[n] = v; guardar(p.filter(Boolean), ics); }, '(quitar)'),
        window.uleamIconos ? el(window.uleamIconos.Selector, { valor: ics[n], cambiar: function (v) { var i = pags.map(function (_, k) { return ics[k] || ''; }); i[n] = v; guardar(pags, i); } })
          : elegir('Icono', D.iconos, ics[n], function (v) { var i = pags.map(function (_, k) { return ics[k] || ''; }); i[n] = v; guardar(pags, i); }, 'Carpeta'),
        el(C.Button, { variant: 'tertiary', disabled: !n, onClick: function () { mover(n, -1); } }, 'Subir'),
        el(C.Button, { variant: 'tertiary', disabled: n === pags.length - 1, onClick: function () { mover(n, 1); } }, 'Bajar'));
    }), elegir('Añadir una pestaña', D.paginas, '', function (v) { if (v) guardar(pags.concat(v), ics); }, 'Elegir página…'));
  }

  function controles(tag, a, poner) {
    function uno(k) { return function (v) { var o = {}; o[k] = v; poner(o); }; }
    if (tag === 'equipo') return casillas('Áreas que se muestran (ninguna = todas)', D.areas, a.areas, uno('areas'));
    if (tag === 'enlaces') return elegir('Menú con los enlaces', D.menus, a.menu, uno('menu'), 'Elegir menú…');
    if (tag === 'accesos') return texto('Texto del botón de cada tarjeta', a.texto, uno('texto'), 'Vacío = Ingresar');
    if (tag === 'consejo') return el(Fragment, null,
      casillas('Secciones de documentos (ninguna = todas)', D.secciones, a.secciones, uno('secciones')),
      elegir('Qué años', [{ value: 'historico', label: 'Solo años anteriores' }, { value: 'todo', label: 'Todos' }], a.vista, uno('vista'), 'Los recientes'));
    if (tag === 'biblioteca') return el(Fragment, null,
      texto('Título', a.titulo, uno('titulo')),
      elegir('Página que abre el enlace', D.paginas, a.pagina, uno('pagina'), 'Ninguna'),
      texto('Texto del enlace', a.enlace, uno('enlace')),
      texto('Texto de ayuda del buscador', a.buscar, uno('buscar')),
      texto('Texto del botón', a.boton, uno('boton')),
      texto('Cuántos documentos recientes', a.recientes, uno('recientes'), 'Vacío = 8'));
    if (tag === 'pestanas') return pestanas(a, poner);
    return null;
  }

  function Automatico(props) {
    var s = leer(props.attributes.text), g = D.guia[s.tag] || { ayuda: '', acciones: [] };
    function poner(cambios) {
      var a = Object.assign({}, s.a, cambios);
      props.setAttributes({ text: escribir(s.tag, a) });
    }
    return el(Fragment, null,
      el(BE.InspectorControls, null,
        el(C.PanelBody, { title: D.nombres[s.tag] }, el('p', null, g.ayuda),
          g.acciones.map(function (x) { return el(C.Button, { key: x.url, variant: 'secondary', href: x.url, target: '_blank' }, x.texto); }),
          controles(s.tag, s.a, poner))),
      el('div', BE.useBlockProps({ className: 'uleam-vista' }),
        el('p', { className: 'uleam-vista-nombre' }, D.nombres[s.tag] + ' · se llena solo. Haga clic para ver sus opciones a la derecha.'),
        el(C.Disabled, null, el(Vista, { block: 'uleam/vista', attributes: { codigo: props.attributes.text } }))));
  }

  wp.hooks.addFilter('editor.BlockEdit', 'uleam/automaticos', wp.compose.createHigherOrderComponent(function (Original) {
    return function (props) {
      return props.name === 'core/shortcode' && leer(props.attributes.text) ? el(Automatico, props) : el(Original, props);
    };
  }, 'uleamAutomaticos'));

  // Cada bloque automático se puede insertar por su nombre.
  Object.keys(D.nombres).forEach(function (tag) {
    wp.blocks.registerBlockVariation('core/shortcode', { name: 'uleam-' + tag, title: D.nombres[tag], category: 'uleam', icon: 'screenoptions',
      description: 'Se llena solo con el contenido del sitio.', attributes: { text: '[' + tag + ']' }, scope: ['inserter'] });
  });
})(window.wp, window.uleamBloques);
