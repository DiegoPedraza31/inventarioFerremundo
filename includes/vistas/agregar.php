<section class="panel revelar">
  <h2 class="titulo">Entrada de mercancía</h2>
  <form method="post" class="escaner" id="formEscaner" autocomplete="off">
    <?= ocultos('entrada') ?>
    <div class="fila">
      <input name="codigo" id="codigo" class="grande" placeholder="Escanea o escribe un código" aria-label="Código de barras" <?= ($form['codigo'] ?? '') === '' ? 'autofocus' : '' ?>>
      <label class="cant">Cantidad<input name="cantidad" type="number" min="1" step="1" value="1" inputmode="numeric"></label>
      <button class="pri">Sumar al stock</button>
      <label class="boton capturar" title="Toma una foto al código de barras">📷 Capturar producto<input type="file" accept="image/*" capture="environment" class="oculto captura" aria-label="Capturar producto con la cámara"></label>
    </div>
  </form>
  <p class="captura-msg" role="status" hidden></p>
  <p class="mut pista">Para productos que ya existen. Si el código no está registrado, se llena el formulario de abajo para crearlo.</p>
  <?php if ($ultimo): $actual = $ultimo; $fichaAcciones = false; require __DIR__ . '/_ficha.php'; endif; ?>
</section>

<section class="panel revelar<?= ($form['codigo'] ?? '') !== '' ? ' resaltar' : '' ?>" id="productoNuevo">
  <div class="encabezado">
    <h2 class="titulo">Producto nuevo</h2>
    <form method="post" enctype="multipart/form-data" id="formImportar">
      <?= ocultos('importar') ?>
      <label class="boton">Importar CSV<input type="file" name="archivo" accept=".csv,text/csv,text/plain" class="oculto" id="archivoCsv"></label>
      <noscript><button>Subir</button></noscript>
    </form>
  </div>
  <?php if (isset($_GET['nuevo']) && ($form['codigo'] ?? '') !== ''): ?>
    <p class="nota-nuevo">Código nuevo listo: completa nombre, precio y stock, y pulsa Agregar.</p>
  <?php endif; ?>
  <form method="post" class="agregar" autocomplete="off">
    <?= ocultos('agregar') ?>
    <input name="codigo" id="nuevoCodigo" placeholder="Código" required maxlength="64" value="<?= e($form['codigo'] ?? '') ?>" aria-label="Código">
    <input name="nombre" placeholder="Nombre del producto" required maxlength="200" value="<?= e($form['nombre'] ?? '') ?>" aria-label="Nombre del producto" <?= ($form['codigo'] ?? '') !== '' ? 'autofocus' : '' ?>>
    <div class="buscador selector-cat"><input name="categoria" placeholder="Categoría" maxlength="100" autocomplete="off" aria-label="Categoría" role="combobox" aria-autocomplete="list" aria-expanded="false" data-categoria value="<?= e($form['categoria'] ?? '') ?>"><ul class="sugerencias" role="listbox" hidden></ul></div>
    <input name="precio" placeholder="Precio (IVA incl.)" inputmode="decimal" required pattern="\s*\$?\s*[0-9][0-9.,]*\s*" title="Escribe el precio, por ejemplo 28500 o 28.500" value="<?= e($form['precio'] ?? '') ?>" aria-label="Precio con IVA incluido">
    <input name="stock" placeholder="Stock" inputmode="numeric" value="<?= e($form['stock'] ?? '') ?>" aria-label="Stock">
    <button class="pri">Agregar</button>
    <textarea name="descripcion" rows="2" placeholder="Descripción (opcional)" aria-label="Descripción" class="desc"><?= e($form['descripcion'] ?? '') ?></textarea>
  </form>
</section>

<?php if ($importacion): $ni = count($importacion['nuevos']); $ne = count($importacion['existen']); ?>
  <section class="panel revelar">
    <h2 class="titulo">Importar <?= e($importacion['archivo']) ?></h2>
    <div class="tarjetas mini">
      <div class="tarjeta verde"><span>Nuevos</span><b><?= $ni ?></b></div>
      <div class="tarjeta azul"><span>Ya existen</span><b><?= $ne ?></b></div>
      <div class="tarjeta naranja"><span>Repetidos en el archivo</span><b><?= count($importacion['repetidos']) ?></b></div>
      <div class="tarjeta roja"><span>Con errores</span><b><?= count($importacion['errores']) ?></b></div>
    </div>
    <?php $avisos = array_merge($importacion['repetidos'], $importacion['errores']); if ($avisos): ?>
      <ul class="lista-avisos"><?php foreach ($avisos as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" class="fila">
      <?= ocultos('') ?>
      <?php if ($ne): ?>
        <label class="radio"><input type="radio" name="existentes" value="omitir" checked> Omitir los que ya existen</label>
        <label class="radio"><input type="radio" name="existentes" value="actualizar"> Actualizarlos con los datos del CSV</label>
      <?php endif; ?>
      <button class="pri" name="accion" value="confirmar_importacion" <?= $ni + $ne ? '' : 'disabled' ?>>Importar</button>
      <button name="accion" value="cancelar_importacion">Cancelar</button>
    </form>
  </section>
<?php endif; ?>

<?php $tituloMovs = 'Entradas de hoy'; $vacioMovs = 'Todavía no hay entradas hoy.'; require __DIR__ . '/_movimientos.php'; ?>
