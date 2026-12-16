// Interacciones pequeñas: escáner global, diálogo de edición, confirmar eliminar, importar CSV.
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const codigo = $('#codigo');

  // Los lectores de códigos escriben muy rápido y terminan con Enter.
  // Si el foco no está en ningún campo, capturamos el escaneo y lo mandamos a la caja de código.
  let buf = '', ultimo = 0;
  document.addEventListener('keydown', e => {
    if (e.target.closest && e.target.closest('input,textarea,select,dialog')) return;
    const ahora = performance.now();
    if (ahora - ultimo > 80) buf = '';
    ultimo = ahora;
    if (e.key === 'Enter' && buf.length >= 3) {
      e.preventDefault();
      codigo.value = buf; buf = '';
      $('#formEscaner').requestSubmit();
      return;
    }
    if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) buf += e.key;
  });

  // En "Agregar producto", el Enter del lector en el campo Código pasa al nombre en vez de enviar.
  const nuevo = $('#nuevoCodigo');
  if (nuevo) nuevo.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); nuevo.form.elements.nombre.focus(); }
  });

  // Ajustar cantidad
  document.querySelectorAll('.ajustar-abrir').forEach(b => b.addEventListener('click', () => {
    const caja = b.parentElement.querySelector('.ajustar');
    caja.hidden = false; b.hidden = true;
    const n = caja.querySelector('input'); n.disabled = false; n.focus();
  }));

  // Editar
  const dlg = $('#dlgEditar');
  document.querySelectorAll('.btn-editar').forEach(b => b.addEventListener('click', () => {
    const p = JSON.parse(b.dataset.p), f = dlg.querySelector('form');
    for (const k of ['id', 'codigo', 'nombre', 'categoria', 'descripcion', 'stock']) f.elements[k].value = p[k] ?? '';
    const precio = Number(p.precio);
    f.elements.precio.value = Number.isInteger(precio) ? precio : precio.toFixed(2);
    dlg.showModal();
    f.elements.nombre.focus();
  }));
  $('.cerrar', dlg).addEventListener('click', () => dlg.close());

  // Eliminar con confirmación
  document.querySelectorAll('.form-eliminar').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(`¿Eliminar "${f.dataset.nombre}"? No se puede deshacer.`)) e.preventDefault();
  }));

  // Importar: al elegir el archivo se sube y se muestra el resumen
  const archivo = $('#archivoCsv');
  if (archivo) archivo.addEventListener('change', () => { if (archivo.files.length) $('#formImportar').submit(); });

  // Que el aviso se vaya solo
  const aviso = $('.aviso:not(.error)');
  if (aviso) setTimeout(() => aviso.classList.add('ido'), 5000);
})();
