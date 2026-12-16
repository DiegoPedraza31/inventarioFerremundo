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
