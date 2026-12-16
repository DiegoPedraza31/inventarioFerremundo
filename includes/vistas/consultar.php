<section class="tarjetas revelar" aria-label="Resumen">
  <div class="tarjeta azul"><span>Productos</span><b><?= numero($res['productos']) ?></b></div>
  <div class="tarjeta naranja"><span>Unidades en stock</span><b><?= numero($res['unidades']) ?></b></div>
  <div class="tarjeta roja"><span>Stock bajo (≤ <?= $bajo ?>)</span><b><?= numero($res['bajo']) ?></b></div>
  <div class="tarjeta verde"><span>Valor del inventario</span><b><?= dinero($res['valor']) ?></b></div>
</section>

<section class="panel revelar">
  <h2 class="titulo">Consultar producto</h2>
  <form method="post" class="escaner" id="formEscaner" autocomplete="off">
    <?= ocultos('consultar', ['q' => $q]) ?>
    <div class="fila">
      <div class="buscador">
        <input name="codigo" id="codigo" class="grande" placeholder="Escanea o escribe un código o nombre" aria-label="Código de barras o nombre" autofocus
          role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sugerencias" data-sugerir>
        <ul class="sugerencias" id="sugerencias" role="listbox" hidden></ul>
      </div>
      <button class="pri">Consultar</button>
      <label class="boton capturar" title="Toma una foto al código de barras">📷 Capturar producto<input type="file" accept="image/*" capture="environment" class="oculto captura" aria-label="Capturar producto con la cámara"></label>
    </div>
  </form>
  <p class="captura-msg" role="status" hidden></p>
  <p class="mut pista">Escanea con el lector aunque el cursor no esté en la caja. Si el código no existe, te aviso aquí.</p>
  <?php if ($actual): $fichaAcciones = true; require __DIR__ . '/_ficha.php'; ?>
  <?php elseif ($verCodigo !== ''): ?>
    <div class="ficha no-existe">
      <div>
        <p class="mut">CÓDIGO <?= e($verCodigo) ?></p>
        <h3>Producto no registrado</h3>
        <p>Este código no está en tu inventario.</p>
        <a class="boton" href="?<?= e(http_build_query(['vista' => 'agregar', 'nuevo' => $verCodigo])) ?>">Crear producto con este código</a>
      </div>
    </div>
  <?php endif; ?>
</section>

<section class="panel revelar">
  <div class="encabezado">
    <h2 class="titulo">Inventario</h2>
    <a class="boton" href="exportar.php">Exportar CSV</a>
  </div>
  <form method="get" class="fila buscar">
    <input type="hidden" name="vista" value="consultar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por código, nombre o categoría" aria-label="Buscar en el inventario">
    <button>Buscar</button>
    <?php if ($q !== ''): ?><a class="boton" href="?vista=consultar">Ver todos</a><?php endif; ?>
  </form>

  <div class="tabla-cont">
    <table>
      <thead><tr><th>Código</th><th>Producto</th><th class="ocultar-m">Categoría</th><th class="n">Precio</th><th class="n">Stock</th><th><span class="sr">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($productos as $p): $st = (int)$p['stock']; ?>
        <tr>
          <td><a href="?<?= e(http_build_query(array_filter(['vista' => 'consultar', 'ver' => $p['codigo'], 'q' => $q]))) ?>"><?= e($p['codigo']) ?></a></td>
          <td><?= e($p['nombre']) ?></td>
          <td class="ocultar-m"><?= e($p['categoria']) ?></td>
          <td class="n"><?= dinero($p['precio']) ?></td>
          <td class="n"><span class="insignia <?= $st <= $bajo ? 'baja' : '' ?>"><?= numero($st) ?></span></td>
          <td class="acciones">
            <button type="button" class="btn-editar" data-p="<?= e(json_encode($p)) ?>">Editar</button>
            <form method="post" class="form-eliminar" data-nombre="<?= e($p['nombre']) ?>">
              <?= ocultos('eliminar', ['id' => $p['id'], 'q' => $q]) ?>
              <button class="peligro">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$productos): ?>
      <p class="mut vacio"><?= $q !== '' ? 'No hay productos que coincidan con la búsqueda.' : 'Aún no hay productos. Créalos en "Agregar".' ?></p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/_editar.php'; ?>
<script type="application/json" id="productosJson"><?= json_encode(array_map(fn($p) => [
    'c' => $p['codigo'], 'n' => $p['nombre'], 'k' => $p['categoria'], 's' => (int)$p['stock'], 'p' => dinero($p['precio']),
], $todos), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script>window.STOCK_BAJO = <?= (int)$bajo ?>;</script>
