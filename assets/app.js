// Interacciones: sonidos, escáner global, envío de formularios sin recargar,
// menú en celular, diálogo de edición, confirmar eliminar e importar CSV.
(() => {
  const $ = (s, el = document) => el.querySelector(s);

  // ---------- Sonidos (Web Audio) ----------
  // El navegador solo deja sonar el audio después de un clic o una tecla,
  // así que el AudioContext se crea con el primer gesto y se reutiliza.
  let audio = null;
  const activarAudio = () => {
    try {
      audio = audio || new (window.AudioContext || window.webkitAudioContext)();
      if (audio.state === 'suspended') audio.resume();
    } catch (e) { audio = null; }
  };
  ['pointerdown', 'keydown', 'touchstart'].forEach(ev => document.addEventListener(ev, activarAudio, {capture: true, passive: true}));

  // Cada sonido es una lista de [frecuencia Hz, duración s]
  const SONIDOS = {
    consulta: [[880, .09]],                        // pitido corto: producto encontrado
    entrada: [[660, .08], [990, .12]],             // sube: se agregó stock
    salida: [[990, .08], [660, .12]],              // baja: se sacó stock
    ok: [[880, .08]],
    error: [[330, .15], [0, .05], [330, .2]],      // grave y doble: no existe o no alcanza
  };
  function sonar(tipo) {
    const notas = SONIDOS[tipo];
    if (!notas) return;
    if (!audio) { try { audio = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { return; } }
    if (audio.state === 'suspended') audio.resume();
    let t = audio.currentTime + .01;
    for (const [f, d] of notas) {
      if (f) {
        const o = audio.createOscillator(), g = audio.createGain();
        o.type = tipo === 'error' ? 'square' : 'sine';
        o.frequency.value = f;
        g.gain.setValueAtTime(.0001, t);
        g.gain.exponentialRampToValueAtTime(tipo === 'error' ? .12 : .25, t + .01);
        g.gain.exponentialRampToValueAtTime(.0001, t + d);
        o.connect(g).connect(audio.destination);
        o.start(t); o.stop(t + d + .02);
      }
      t += d;
    }
  }
  // Sonido que manda el servidor (por ejemplo después de una recarga normal)
  const sonidoPendiente = () => {
    const c = $('#contenido');
    if (c && c.dataset.sonido) { sonar(c.dataset.sonido); delete c.dataset.sonido; }
  };

  // ---------- Al cargar o cambiar el contenido ----------
  // Pone el cursor en el campo que toca y lo deja a la vista (en el celular el teclado tapa media pantalla)
  function enfocar() {
    const foco = $('[autofocus]', $('.principal')) || $('#codigo');
    if (!foco) return;
    foco.focus({preventScroll: true});
    if (foco.select) foco.select();
    const nuevo = $('#productoNuevo.resaltar');
    (nuevo || foco).scrollIntoView({block: nuevo ? 'start' : 'center', behavior: 'smooth'});
  }

  function preparar() {
    sonidoPendiente();
    const aviso = $('.aviso:not(.error)');
    if (aviso) setTimeout(() => aviso.classList.add('ido'), 5000);
  }

  // ---------- Formularios sin recargar ----------
  // Los formularios POST se envían con fetch y solo se cambia el contenido principal.
  // Así el sonido suena en la misma página donde escaneaste (no se pierde al recargar).
  let enviando = false;
  document.addEventListener('submit', async e => {
    const form = e.target;
    if ((form.method || '').toLowerCase() !== 'post') return;
    if (form.classList.contains('form-eliminar') && !confirm(`¿Eliminar "${form.dataset.nombre}"? No se puede deshacer.`)) { e.preventDefault(); return; }
    if (!window.fetch || !window.DOMParser) return;
    e.preventDefault();
    if (enviando) return;
    enviando = true;
    try {
      const datos = new FormData(form);
      if (e.submitter && e.submitter.name) datos.set(e.submitter.name, e.submitter.value);
      const r = await fetch(form.action || location.href, {method: 'POST', body: datos, credentials: 'same-origin'});
      const html = await r.text();
      const nuevo = new DOMParser().parseFromString(html, 'text/html');
      const destino = new URL(r.url);
      const vistaDe = u => new URL(u, location.href).searchParams.get('vista') || 'consultar';
      // Si cambió de vista (por ejemplo "Crear producto"), se navega normal
      if (!r.ok || !$('.principal', nuevo) || vistaDe(destino) !== vistaDe(location.href)) { location.href = destino; return; }
      const dlg = $('#dlgEditar'); if (dlg && dlg.open) dlg.close();
      $('.principal').replaceWith(document.adoptNode($('.principal', nuevo)));
      for (const id of ['codigos', 'categorias']) { const a = $('#' + id), b = $('#' + id, nuevo); if (a && b) a.replaceWith(document.adoptNode(b)); }
      document.title = nuevo.title;
      history.replaceState(null, '', destino.pathname + destino.search);
      preparar();
      enfocar();
    } catch (err) {
      form.submit(); // si algo falla, envío normal
    } finally {
      enviando = false;
    }
  });

  // ---------- Sugerencias al escribir en Consultar ----------
  // Lista propia (no la del navegador): nombre, código, categoría, precio y stock.
  // No aparece durante un escaneo de pistola (teclas muy rápidas) y Enter solo elige
  // una sugerencia si se marcó con las flechas o el mouse.
  const sinTildes = t => String(t).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  let sug = {lista: [], activo: -1, tiempos: [], temporizador: null};
  const productos = () => { const j = $('#productosJson'); return j ? (j._datos ??= JSON.parse(j.textContent)) : []; };
  const resaltar = (texto, q) => {
    const i = sinTildes(texto).indexOf(q);
    if (!q || i < 0) return esc(texto);
    return esc(texto.slice(0, i)) + '<mark>' + esc(texto.slice(i, i + q.length)) + '</mark>' + esc(texto.slice(i + q.length));
  };
  function esc(t) { return String(t).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c])); }
  function cerrarSug() {
    const ul = $('#sugerencias'), inp = $('[data-sugerir]');
    if (ul) { ul.hidden = true; ul.innerHTML = ''; }
    if (inp) { inp.setAttribute('aria-expanded', 'false'); inp.removeAttribute('aria-activedescendant'); }
    sug.lista = []; sug.activo = -1;
  }
  function mostrarSug(inp) {
    const ul = $('#sugerencias'), q = sinTildes(inp.value.trim());
    if (!ul || !q) return cerrarSug();
    const bajo = window.STOCK_BAJO ?? 5;
    const puntaje = p => {
      const c = sinTildes(p.c), n = sinTildes(p.n), k = sinTildes(p.k);
      if (c === q) return 0; if (c.startsWith(q)) return 1; if (n.startsWith(q)) return 2;
      if (n.includes(q)) return 3; if (c.includes(q)) return 4; if (k.includes(q)) return 5; return -1;
    };
    sug.lista = productos().map(p => [puntaje(p), p]).filter(([x]) => x >= 0)
      .sort((a, b) => a[0] - b[0] || a[1].n.localeCompare(b[1].n, 'es')).slice(0, 30).map(([, p]) => p);
    sug.activo = -1;
    ul.innerHTML = sug.lista.length ? sug.lista.map((p, i) => `<li role="option" id="sug${i}" data-i="${i}" aria-selected="false">
        <span class="sn">${resaltar(p.n, q)}</span>
        <span class="sc">${resaltar(p.c, q)}</span>
        <span class="sd"><span class="cat">${resaltar(p.k, q)}</span><b>${esc(p.p)}</b><span class="insignia ${p.s <= bajo ? 'baja' : ''}">${esc(p.s.toLocaleString('es-CO'))}</span></span>
      </li>`).join('') : '<li class="vacia" aria-disabled="true">Sin coincidencias. Pulsa Consultar para buscar este código.</li>';
    ul.hidden = false;
    inp.setAttribute('aria-expanded', 'true');
  }
  function marcar(i) {
    const ul = $('#sugerencias'), inp = $('[data-sugerir]');
    if (!sug.lista.length) return;
    sug.activo = (i + sug.lista.length) % sug.lista.length;
    ul.querySelectorAll('li[role=option]').forEach((li, k) => li.setAttribute('aria-selected', k === sug.activo));
    const li = $('#sug' + sug.activo); li.scrollIntoView({block: 'nearest'});
    inp.setAttribute('aria-activedescendant', li.id);
  }
  function elegir(i) {
    const p = sug.lista[i], inp = $('[data-sugerir]');
    if (!p) return;
    inp.value = p.c;
    cerrarSug();
    $('#formEscaner').requestSubmit();
  }
  document.addEventListener('input', e => {
    if (!e.target.matches('[data-sugerir]')) return;
    const ahora = performance.now();
    sug.tiempos.push(ahora); sug.tiempos = sug.tiempos.slice(-4);
    clearTimeout(sug.temporizador);
    // Si las últimas teclas llegaron muy rápido es la pistola: no se muestra la lista
    const rapido = sug.tiempos.length >= 3 && (sug.tiempos.at(-1) - sug.tiempos[0]) / (sug.tiempos.length - 1) < 35;
    if (rapido) { cerrarSug(); return; }
    sug.temporizador = setTimeout(() => mostrarSug(e.target), 120);
  });
  document.addEventListener('keydown', e => {
    if (!e.target.matches || !e.target.matches('[data-sugerir]')) return;
    const abierta = !$('#sugerencias').hidden && sug.lista.length;
    if (e.key === 'ArrowDown') { e.preventDefault(); if (!abierta) mostrarSug(e.target); marcar(sug.activo + 1); }
    else if (e.key === 'ArrowUp' && abierta) { e.preventDefault(); marcar(sug.activo - 1); }
    else if (e.key === 'Escape' && !$('#sugerencias').hidden) { e.preventDefault(); cerrarSug(); }
    else if (e.key === 'Enter') { clearTimeout(sug.temporizador); if (abierta && sug.activo >= 0) { e.preventDefault(); elegir(sug.activo); } else cerrarSug(); }
  });
  // mousedown para que el clic no le quite el foco a la caja antes de elegir
  document.addEventListener('mousedown', e => {
    const li = e.target.closest('#sugerencias li[role=option]');
    if (li) { e.preventDefault(); elegir(+li.dataset.i); return; }
    if (!e.target.closest('.buscador')) cerrarSug();
  });
  document.addEventListener('focusout', e => { if (e.target.matches && e.target.matches('[data-sugerir]')) setTimeout(() => { if (document.activeElement !== e.target) cerrarSug(); }, 150); });

  // ---------- Selector de categoría (Agregar y Editar) ----------
  // Lista con el mismo estilo de las sugerencias; al final siempre "+ Crear categoría".
  const listaCategorias = () => { const j = $('#categoriasJson'); return j ? (j._datos ??= JSON.parse(j.textContent)) : []; };
  const estadoCat = inp => inp._cat ??= {lista: [], activo: -1};
  const ulDe = inp => inp.parentElement.querySelector('.sugerencias');
  function cerrarCat(inp) {
    const ul = ulDe(inp); ul.hidden = true; ul.innerHTML = '';
    inp.setAttribute('aria-expanded', 'false');
    const st = estadoCat(inp); st.lista = []; st.activo = -1;
  }
  function abrirCat(inp) {
    const ul = ulDe(inp), st = estadoCat(inp), texto = inp.value.trim(), q = sinTildes(texto);
    const todas = listaCategorias();
    const exacta = todas.find(c => sinTildes(c.n) === q);
    st.lista = todas.filter(c => !q || sinTildes(c.n).includes(q))
      .sort((a, b) => (sinTildes(a.n).startsWith(q) ? 0 : 1) - (sinTildes(b.n).startsWith(q) ? 0 : 1) || a.n.localeCompare(b.n, 'es'))
      .map(c => ({tipo: 'cat', n: c.n, c: c.c}));
    if (!exacta) st.lista.push({tipo: 'nueva', n: texto});
    st.activo = -1;
    ul.innerHTML = st.lista.map((x, i) => x.tipo === 'cat'
      ? `<li role="option" data-i="${i}" aria-selected="false" class="cat-fila"><span class="sn">${resaltar(x.n, q)}</span><span class="sd">${x.c} producto${x.c === 1 ? '' : 's'}</span></li>`
      : `<li role="option" data-i="${i}" aria-selected="false" class="cat-nueva">+ ${x.n ? `Crear categoría «<b>${esc(x.n)}</b>»` : 'Nueva categoría'}</li>`).join('');
    ul.hidden = false;
    inp.setAttribute('aria-expanded', 'true');
  }
  function marcarCat(inp, i) {
    const st = estadoCat(inp), ul = ulDe(inp);
    if (!st.lista.length) return;
    st.activo = (i + st.lista.length) % st.lista.length;
    ul.querySelectorAll('li').forEach((li, k) => li.setAttribute('aria-selected', k === st.activo));
    ul.querySelectorAll('li')[st.activo].scrollIntoView({block: 'nearest'});
  }
  async function elegirCat(inp, i) {
    const x = estadoCat(inp).lista[i];
    if (!x) return;
    if (x.tipo === 'cat') { inp.value = x.n; cerrarCat(inp); return; }
    if (!x.n) { cerrarCat(inp); inp.value = ''; inp.placeholder = 'Escribe el nombre de la nueva categoría'; inp.focus(); return; }
    // Crea la categoría en el servidor y la deja seleccionada
    const datos = new FormData();
    datos.set('token', $('input[name=token]').value); datos.set('accion', 'crear_categoria'); datos.set('nombre', x.n);
    try {
      const r = await (await fetch(location.pathname, {method: 'POST', body: datos, credentials: 'same-origin'})).json();
      if (!r.ok) { sonar('error'); return; }
      const lista = listaCategorias();
      if (!lista.some(c => c.n === r.nombre)) lista.push({n: r.nombre, c: 0});
      inp.value = r.nombre;
      sonar('ok');
    } catch (e) { inp.value = x.n; }
    cerrarCat(inp);
  }
  document.addEventListener('focusin', e => { if (e.target.matches && e.target.matches('[data-categoria]')) abrirCat(e.target); });
  document.addEventListener('input', e => { if (e.target.matches('[data-categoria]')) abrirCat(e.target); });
  document.addEventListener('keydown', e => {
    const inp = e.target;
    if (!inp.matches || !inp.matches('[data-categoria]')) return;
    const st = estadoCat(inp), abierta = !ulDe(inp).hidden;
    if (e.key === 'ArrowDown') { e.preventDefault(); if (!abierta) abrirCat(inp); marcarCat(inp, st.activo + 1); }
    else if (e.key === 'ArrowUp' && abierta) { e.preventDefault(); marcarCat(inp, st.activo - 1); }
    else if (e.key === 'Escape' && abierta) { e.preventDefault(); e.stopPropagation(); cerrarCat(inp); }
    else if (e.key === 'Enter' && abierta) {
      // Enter elige la marcada; si no hay ninguna, la categoría igual a lo escrito o "Crear categoría"
      e.preventDefault();
      if (st.activo >= 0) return elegirCat(inp, st.activo);
      const q = sinTildes(inp.value.trim());
      if (!q) return cerrarCat(inp);
      const i = st.lista.findIndex(x => (x.tipo === 'cat' && sinTildes(x.n) === q) || x.tipo === 'nueva');
      elegirCat(inp, i >= 0 ? i : 0);
    }
    else if (e.key === 'Tab' && abierta) cerrarCat(inp);
  });
  document.addEventListener('mousedown', e => {
    const li = e.target.closest('.selector-cat .sugerencias li');
    if (li) { e.preventDefault(); elegirCat(li.closest('.selector-cat').querySelector('input'), +li.dataset.i); return; }
    document.querySelectorAll('[data-categoria]').forEach(inp => { if (!inp.parentElement.contains(e.target) && !ulDe(inp).hidden) cerrarCat(inp); });
  });
  document.addEventListener('focusout', e => {
    if (e.target.matches && e.target.matches('[data-categoria]')) setTimeout(() => { if (document.activeElement !== e.target) cerrarCat(e.target); }, 150);
  });

  // ---------- Precio obligatorio y mayor que 0 ----------
  const MSG_PRECIO = 'Pon el precio del producto (mayor que 0), por ejemplo 28500 o 28.500.';
  function revisarPrecio(inp) {
    const t = inp.value.replace(/[\s$]/g, '');
    // 28.500 o 28,500 son miles; 1.500,50 lleva decimales
    const n = Number(t.replace(/[.,](?=\d{3}(\D|$))/g, '').replace(',', '.'));
    inp.setCustomValidity(t && n > 0 ? '' : MSG_PRECIO);
  }
  document.addEventListener('input', e => { if (e.target.name === 'precio') revisarPrecio(e.target); });
  // Al pulsar Agregar o Guardar se revisa el precio antes de que el navegador valide el formulario
  document.addEventListener('click', e => {
    const b = e.target.closest('button:not([type=button])');
    const p = b && b.form && b.form.elements.precio;
    if (p) revisarPrecio(p);
  }, true);
  let ultimoInvalido = 0;
  document.addEventListener('invalid', e => {
    if (e.target.name === 'precio') revisarPrecio(e.target);
    if (performance.now() - ultimoInvalido > 400) sonar('error');
    ultimoInvalido = performance.now();
  }, true);

  // ---------- Lector de códigos con el foco fuera de las cajas ----------
  // Los lectores escriben muy rápido y terminan con Enter.
  let buf = '', ultimo = 0;
  document.addEventListener('keydown', e => {
    if (e.target.closest && e.target.closest('input,textarea,select,dialog')) return;
    const ahora = performance.now();
    if (ahora - ultimo > 80) buf = '';
    ultimo = ahora;
    const codigo = $('#codigo');
    if (e.key === 'Enter' && buf.length >= 3 && codigo) {
      e.preventDefault();
      codigo.value = buf; buf = '';
      $('#formEscaner').requestSubmit();
      return;
    }
    if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) buf += e.key;
  });

  // En "Producto nuevo", el Enter del lector en el campo Código pasa al nombre en vez de enviar.
  document.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.id === 'nuevoCodigo') { e.preventDefault(); e.target.form.elements.nombre.focus(); }
  });

  // ---------- Clics ----------
  document.addEventListener('click', e => {
    // Ajustar cantidad
    const abrirAjuste = e.target.closest('.ajustar-abrir');
    if (abrirAjuste) {
      const caja = abrirAjuste.parentElement.querySelector('.ajustar');
      caja.hidden = false; abrirAjuste.hidden = true;
      const n = caja.querySelector('input'); n.disabled = false; n.focus();
      return;
    }
    // Editar
    const editar = e.target.closest('.btn-editar');
    if (editar) {
      const dlg = $('#dlgEditar'), p = JSON.parse(editar.dataset.p), f = dlg.querySelector('form');
      for (const k of ['id', 'codigo', 'nombre', 'categoria', 'descripcion', 'stock']) f.elements[k].value = p[k] ?? '';
      const precio = Number(p.precio);
      f.elements.precio.value = Number.isInteger(precio) ? precio : precio.toFixed(2);
      dlg.showModal();
      f.elements.nombre.focus();
      return;
    }
    if (e.target.closest('#dlgEditar .cerrar')) $('#dlgEditar').close();
  });

  // ---------- Capturar producto con la cámara del celular ----------
  // Se toma una foto (input file con capture) y se lee el código en el navegador.
  // Primero con el lector incorporado (BarcodeDetector: Chrome en Android);
  // si no existe, con la librería ZXing si está guardada en assets/js/zxing.min.js.
  const FORMATOS = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code'];
  function mensajeCaptura(texto, info) {
    const m = $('.captura-msg');
    if (!m) return;
    m.textContent = texto; m.hidden = !texto; m.classList.toggle('info', !!info);
  }
  async function leerConDetector(archivo) {
    if (!('BarcodeDetector' in window)) return undefined;
    const soportados = await BarcodeDetector.getSupportedFormats();
    const formatos = FORMATOS.filter(f => soportados.includes(f));
    if (!formatos.length) return undefined;
    const img = await createImageBitmap(archivo);
    const r = await new BarcodeDetector({formats: formatos}).detect(img);
    return r.length ? r[0].rawValue : null;
  }
  let zxingCarga = null;
  function cargarZxing() {
    if (window.ZXing) return Promise.resolve(true);
    return zxingCarga ??= new Promise(ok => {
      const s = document.createElement('script');
      s.src = 'assets/js/zxing.min.js';
      s.onload = () => ok(!!window.ZXing);
      s.onerror = () => ok(false);
      document.head.appendChild(s);
    });
  }
  // Dibuja la foto en un canvas de máximo 1280 px de lado, opcionalmente girada 90°
  async function fotoEnCanvas(archivo, girar) {
    const img = await createImageBitmap(archivo);
    const escala = Math.min(1, 1280 / Math.max(img.width, img.height));
    const w = Math.round(img.width * escala), h = Math.round(img.height * escala);
    const c = document.createElement('canvas');
    c.width = girar ? h : w; c.height = girar ? w : h;
    const ctx = c.getContext('2d');
    if (girar) { ctx.translate(h, 0); ctx.rotate(Math.PI / 2); }
    ctx.drawImage(img, 0, 0, w, h);
    return c;
  }
  async function leerConZxing(archivo) {
    if (!(await cargarZxing())) return undefined;
    const Z = window.ZXing, F = Z.BarcodeFormat;
    const pistas = new Map();
    pistas.set(Z.DecodeHintType.TRY_HARDER, true);
    pistas.set(Z.DecodeHintType.POSSIBLE_FORMATS, [F.EAN_13, F.EAN_8, F.UPC_A, F.UPC_E, F.CODE_128, F.CODE_39, F.QR_CODE]);
    const lector = new Z.MultiFormatReader();
    lector.setHints(pistas);
    for (const girar of [false, true]) {
      try {
        const canvas = await fotoEnCanvas(archivo, girar);
        const fuente = new Z.HTMLCanvasElementLuminanceSource(canvas);
        const r = lector.decodeWithState(new Z.BinaryBitmap(new Z.HybridBinarizer(fuente)));
        if (r && r.getText()) return r.getText();
      } catch (e) { /* no encontró código en esta orientación */ }
    }
    return null;
  }
  async function leerFoto(input) {
    const archivo = input.files[0];
    input.value = '';
    if (!archivo) return;
    const boton = input.closest('.capturar');
    boton.classList.add('leyendo');
    mensajeCaptura('Leyendo el código…', true);
    let codigo;
    try {
      codigo = await leerConDetector(archivo);
      if (codigo === undefined) codigo = await leerConZxing(archivo);
    } catch (e) { codigo = null; }
    boton.classList.remove('leyendo');
    if (codigo === undefined) {
      mensajeCaptura('Este navegador no puede leer códigos desde una foto. Usa Chrome en Android o la pistola lectora.');
      sonar('error'); return;
    }
    if (!codigo) {
      mensajeCaptura('No se pudo leer el código. Intenta con más luz y más cerca, con el código derecho y enfocado.');
      sonar('error'); return;
    }
    mensajeCaptura('');
    const campo = $('#codigo');
    campo.value = codigo.trim();
    $('#formEscaner').requestSubmit();
  }

  // Importar: al elegir el archivo se sube y se muestra el resumen
  document.addEventListener('change', e => {
    if (e.target.classList.contains('captura')) { leerFoto(e.target); return; }
    if (e.target.id === 'archivoCsv' && e.target.files.length) $('#formImportar').requestSubmit();
  });

  // ---------- Menú lateral en escritorio: recogido y se extiende con el cursor ----------
  const escritorio = matchMedia('(min-width: 821px)');
  const lat = $('#lateral');
  const extender = si => lat.classList.toggle('extendido', si && escritorio.matches);
  // Después de elegir una opción el menú queda recogido aunque el cursor siga encima,
  // hasta que el cursor salga del menú.
  let bloqueado = false;
  try { bloqueado = sessionStorage.getItem('menuRecogido') === '1'; sessionStorage.removeItem('menuRecogido'); } catch (e) {}
  // La primera vez de la sesión el menú se muestra extendido con la animación y luego se recoge solo
  if (!document.documentElement.classList.contains('menu-visto') && escritorio.matches) {
    extender(true);
    setTimeout(() => { if (!lat.matches(':hover') && !lat.contains(document.activeElement)) extender(false); }, 2600);
  }
  document.addEventListener('mousemove', e => { if (bloqueado && !lat.contains(e.target)) bloqueado = false; }, {passive: true});
  lat.addEventListener('mouseenter', () => { if (!bloqueado) extender(true); });
  lat.addEventListener('mouseleave', () => { bloqueado = false; if (!lat.contains(document.activeElement)) extender(false); });
  lat.addEventListener('focusin', () => extender(true));
  lat.addEventListener('focusout', e => { if (!lat.contains(e.relatedTarget) && !lat.matches(':hover')) extender(false); });
  lat.addEventListener('click', e => {
    if (!e.target.closest('nav a') || !escritorio.matches) return;
    bloqueado = true;
    extender(false);
    try { sessionStorage.setItem('menuRecogido', '1'); } catch (err) {}
  });

  // ---------- Menú lateral en celular ----------
  const lateral = $('#lateral'), velo = $('#velo');
  const menu = abierto => {
    lateral.classList.toggle('abierto', abierto);
    velo.hidden = !abierto;
    $('#abrirMenu')?.setAttribute('aria-expanded', abierto);
    if (abierto) lateral.querySelector('nav a').focus();
  };
  document.addEventListener('click', e => { if (e.target.closest('#abrirMenu')) menu(true); });
  velo.addEventListener('click', () => menu(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && lateral.classList.contains('abierto')) menu(false); });

  preparar();
  if ($('#productoNuevo.resaltar')) enfocar();
})();
