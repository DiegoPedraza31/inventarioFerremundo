<?php /** @var array $productos, $res, $form, $modos */ ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ferremundo · Inventario</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/estilos.css?v=<?= filemtime(__DIR__ . '/../assets/estilos.css') ?>">
</head>
<body>
<aside class="lateral">
  <div class="marca">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="Ferremundo Constructor">
    <?php else: ?><span class="marca-txt">FERREMUNDO<small>CONSTRUCTOR</small></span><?php endif; ?>
  </div>
  <p class="menu-tit">MENÚ</p>
  <nav>
    <a href="index.php" class="activo" aria-current="page">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.3L18.7 8 12 11.7 5.3 8 12 4.3ZM5 9.7l6 3.3v6.6l-6-3.3V9.7Zm8 9.9V13l6-3.3v6.6l-6 3.3Z"/></svg>
      Inventario</a>
    <span class="pronto" title="Próximamente">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.5L21 8H6.2M10 20a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm9 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Facturar <small>Pronto</small></span>
    <span class="pronto" title="Próximamente">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6Zm0 0v6h6M8 13h8M8 17h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Facturas <small>Pronto</small></span>
  </nav>
</aside>

<div class="principal">
  <header class="cabecera">
    <h1>Inventario</h1>
    <p><?= e(fecha_larga()) ?></p>
  </header>

  <main class="contenido">
    <?php if ($aviso): ?>
      <p class="aviso <?= $aviso['tipo'] === 'error' ? 'error' : '' ?>" role="status"><?= e($aviso['texto']) ?></p>
    <?php endif; ?>

    <section class="tarjetas" aria-label="Resumen">
      <div class="tarjeta azul"><span>Productos</span><b><?= numero($res['productos']) ?></b></div>
      <div class="tarjeta naranja"><span>Unidades en stock</span><b><?= numero($res['unidades']) ?></b></div>
      <div class="tarjeta roja"><span>Stock bajo (≤ <?= $bajo ?>)</span><b><?= numero($res['bajo']) ?></b></div>
      <div class="tarjeta verde"><span>Valor del inventario</span><b><?= dinero($res['valor']) ?></b></div>
    </section>

    <section class="panel">
      <h2 class="titulo">Escanear</h2>
      <div class="escaner">
        <form method="post" class="modos" aria-label="Modo de escaneo">
          <input type="hidden" name="token" value="<?= e(token()) ?>">
          <input type="hidden" name="accion" value="modo">
          <?php foreach ($modos as $k => $t): ?>
            <button name="modo" value="<?= $k ?>" aria-pressed="<?= $modo === $k ? 'true' : 'false' ?>"><?= e($t) ?></button>
          <?php endforeach; ?>
        </form>
        <form method="post" class="fila" id="formEscaner" autocomplete="off">
          <input type="hidden" name="token" value="<?= e(token()) ?>">
          <input type="hidden" name="accion" value="escanear">
          <input type="hidden" name="q" value="<?= e($q) ?>">
          <input name="codigo" id="codigo" class="grande" placeholder="Escanea o escribe un código" aria-label="Código de barras" <?= $form['codigo'] === '' ? 'autofocus' : '' ?>>
          <button class="pri">Buscar</button>
        </form>
      </div>
      <p class="mut pista"><?= e([
          'ver' => 'Modo consulta: escanea para ver el producto. No hace falta hacer clic en la caja.',
          'entrada' => 'Modo entrada: cada escaneo suma 1 unidad. Si el código no existe, se llena el formulario de abajo.',
          'salida' => 'Modo salida: cada escaneo resta 1 unidad.',
      ][$modo]) ?></p>

      <?php if ($verCodigo !== '' && $actual): $st = (int)$actual['stock']; ?>
        <div class="ficha">
          <div>
            <p class="mut">CÓDIGO <?= e($actual['codigo']) ?><?= $actual['categoria'] !== '' ? ' · ' . e($actual['categoria']) : '' ?></p>
            <h3><?= e($actual['nombre']) ?></h3>
            <?php if ($actual['descripcion']): ?><p><?= e($actual['descripcion']) ?></p><?php endif; ?>
            <form method="post" class="fila">
              <input type="hidden" name="token" value="<?= e(token()) ?>">
              <input type="hidden" name="accion" value="ajustar">
              <input type="hidden" name="id" value="<?= (int)$actual['id'] ?>">
              <input type="hidden" name="q" value="<?= e($q) ?>">
              <button name="delta" value="-1">−1</button>
              <button name="delta" value="1">+1</button>
              <button type="button" class="ajustar-abrir">Ajustar cantidad…</button>
              <span class="ajustar" hidden><input type="number" name="cantidad" step="1" class="corto" placeholder="ej. 12 o -5" aria-label="Cantidad a sumar o restar" disabled><button class="pri" name="delta" value="0">Aplicar</button></span>
              <button type="button" class="btn-editar" data-p="<?= e(json_encode($actual)) ?>">Editar</button>
            </form>
          </div>
          <div class="numeros">
            <div><b class="<?= $st <= $bajo ? 'rojo' : '' ?>"><?= numero($st) ?></b>en stock</div>
            <div><b><?= dinero($actual['precio']) ?></b>precio</div>
          </div>
        </div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <h2 class="titulo">Agregar producto</h2>
      <form method="post" class="agregar" autocomplete="off">
        <input type="hidden" name="token" value="<?= e(token()) ?>">
        <input type="hidden" name="accion" value="agregar">
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <input name="codigo" id="nuevoCodigo" placeholder="Código" required maxlength="64" value="<?= e($form['codigo'] ?? '') ?>" aria-label="Código">
        <input name="nombre" placeholder="Nombre del producto" required maxlength="200" value="<?= e($form['nombre'] ?? '') ?>" aria-label="Nombre del producto" <?= ($form['codigo'] ?? '') !== '' ? 'autofocus' : '' ?>>
        <input name="categoria" placeholder="Categoría" maxlength="100" list="categorias" value="<?= e($form['categoria'] ?? '') ?>" aria-label="Categoría">
        <input name="precio" placeholder="Precio (IVA incl.)" inputmode="decimal" value="<?= e($form['precio'] ?? '') ?>" aria-label="Precio con IVA incluido">
        <input name="stock" placeholder="Stock" inputmode="numeric" value="<?= e($form['stock'] ?? '') ?>" aria-label="Stock">
        <button class="pri">Agregar</button>
      </form>
      <datalist id="categorias">
        <?php foreach (array_unique(array_filter(array_column($productos, 'categoria'))) as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
      </datalist>
    </section>

    <?php if ($importacion): $ni = count($importacion['nuevos']); $ne = count($importacion['existen']); ?>
      <section class="panel">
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
          <input type="hidden" name="token" value="<?= e(token()) ?>">
          <?php if ($ne): ?>
            <label class="radio"><input type="radio" name="existentes" value="omitir" checked> Omitir los que ya existen</label>
            <label class="radio"><input type="radio" name="existentes" value="actualizar"> Actualizarlos con los datos del CSV</label>
          <?php endif; ?>
          <button class="pri" name="accion" value="confirmar_importacion" <?= $ni + $ne ? '' : 'disabled' ?>>Importar</button>
          <button name="accion" value="cancelar_importacion" formnovalidate>Cancelar</button>
        </form>
      </section>
    <?php endif; ?>

    <section class="panel">
      <div class="encabezado">
        <h2 class="titulo">Inventario</h2>
        <div class="fila">
          <a class="boton" href="exportar.php">Exportar CSV</a>
          <form method="post" enctype="multipart/form-data" id="formImportar">
            <input type="hidden" name="token" value="<?= e(token()) ?>">
            <input type="hidden" name="accion" value="importar">
            <label class="boton">Importar CSV<input type="file" name="archivo" accept=".csv,text/csv,text/plain" class="oculto" id="archivoCsv"></label>
            <noscript><button>Subir</button></noscript>
          </form>
        </div>
      </div>
      <form method="get" class="fila buscar">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por código, nombre o categoría" aria-label="Buscar en el inventario">
        <button>Buscar</button>
        <?php if ($q !== ''): ?><a class="boton" href="index.php">Ver todos</a><?php endif; ?>
      </form>

      <div class="tabla-cont">
        <table>
          <thead><tr><th>Código</th><th>Producto</th><th class="ocultar-m">Categoría</th><th class="n">Precio</th><th class="n">Stock</th><th><span class="sr">Acciones</span></th></tr></thead>
          <tbody>
          <?php foreach ($productos as $p): $st = (int)$p['stock']; ?>
            <tr>
              <td><a href="?<?= e(http_build_query(['ver' => $p['codigo']] + ($q !== '' ? ['q' => $q] : []))) ?>"><?= e($p['codigo']) ?></a></td>
              <td><?= e($p['nombre']) ?></td>
              <td class="ocultar-m"><?= e($p['categoria']) ?></td>
              <td class="n"><?= dinero($p['precio']) ?></td>
              <td class="n"><span class="insignia <?= $st <= $bajo ? 'baja' : '' ?>"><?= numero($st) ?></span></td>
              <td class="acciones">
                <button type="button" class="btn-editar" data-p="<?= e(json_encode($p)) ?>">Editar</button>
                <form method="post" class="form-eliminar" data-nombre="<?= e($p['nombre']) ?>">
                  <input type="hidden" name="token" value="<?= e(token()) ?>">
                  <input type="hidden" name="accion" value="eliminar">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <input type="hidden" name="q" value="<?= e($q) ?>">
                  <button class="peligro">Eliminar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php if (!$productos): ?>
          <p class="mut vacio"><?= $q !== '' ? 'No hay productos que coincidan con la búsqueda.' : 'Aún no hay productos. Escanea un código o usa "Agregar producto".' ?></p>
        <?php endif; ?>
      </div>
    </section>
  </main>
</div>

<dialog id="dlgEditar">
  <form method="post" autocomplete="off">
    <h2 class="titulo">Editar producto</h2>
    <input type="hidden" name="token" value="<?= e(token()) ?>">
    <input type="hidden" name="accion" value="editar">
    <input type="hidden" name="id">
    <input type="hidden" name="q" value="<?= e($q) ?>">
    <label>Código<input name="codigo" required maxlength="64"></label>
    <label>Nombre<input name="nombre" required maxlength="200"></label>
    <label>Categoría<input name="categoria" maxlength="100" list="categorias"></label>
    <label>Descripción<textarea name="descripcion" rows="2"></textarea></label>
    <div class="dos">
      <label>Precio (IVA incl.)<input name="precio" inputmode="decimal"></label>
      <label>Stock<input name="stock" inputmode="numeric"></label>
    </div>
    <div class="fila fin">
      <button type="button" class="cerrar">Cancelar</button>
      <button class="pri">Guardar</button>
    </div>
  </form>
</dialog>

<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>
</html>
