<section class="panel revelar">
  <h2 class="titulo">Registrar salida</h2>
  <form method="post" class="escaner salida" id="formEscaner" autocomplete="off">
    <?= ocultos('salida') ?>
    <div class="fila">
      <input name="codigo" id="codigo" class="grande" list="codigos" placeholder="Escanea o escribe un código" aria-label="Código de barras" value="<?= e($prefijo) ?>" autofocus>
      <label class="cant">Cantidad<input name="cantidad" type="number" min="1" step="1" value="1" inputmode="numeric"></label>
      <button class="pri">Descontar</button>
      <label class="boton capturar" title="Toma una foto al código de barras">📷 Capturar producto<input type="file" accept="image/*" capture="environment" class="oculto captura" aria-label="Capturar producto con la cámara"></label>
    </div>
  </form>
  <p class="captura-msg" role="status" hidden></p>
  <p class="mut pista">Cada escaneo descuenta la cantidad indicada (1 por defecto). Nunca deja el stock por debajo de 0.</p>
  <?php if ($ultimo): $actual = $ultimo; $fichaAcciones = false; require __DIR__ . '/_ficha.php'; endif; ?>
</section>

<?php $tituloMovs = 'Salidas de hoy'; $vacioMovs = 'Todavía no hay salidas hoy.'; require __DIR__ . '/_movimientos.php'; ?>
