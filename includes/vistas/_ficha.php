<?php /** Ficha de un producto. Usa $actual, $bajo y opcionalmente $fichaAcciones */
$st = (int)$actual['stock']; ?>
<div class="ficha">
  <div>
    <p class="mut">CÓDIGO <?= e($actual['codigo']) ?><?= $actual['categoria'] !== '' ? ' · ' . e($actual['categoria']) : '' ?></p>
    <h3><?= e($actual['nombre']) ?></h3>
    <?php if ($actual['descripcion']): ?><p><?= e($actual['descripcion']) ?></p><?php endif; ?>
    <?php if (!empty($fichaAcciones)): ?>
      <form method="post" class="fila">
        <?= ocultos('ajustar', ['id' => $actual['id'], 'q' => $q]) ?>
        <button name="delta" value="-1">−1</button>
        <button name="delta" value="1">+1</button>
        <button type="button" class="ajustar-abrir">Ajustar cantidad…</button>
        <span class="ajustar" hidden><input type="number" name="cantidad" step="1" class="corto" placeholder="ej. 12 o -5" aria-label="Cantidad a sumar o restar" disabled><button class="pri" name="delta" value="0">Aplicar</button></span>
        <button type="button" class="btn-editar" data-p="<?= e(json_encode($actual)) ?>">Editar</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="numeros">
    <div><b class="<?= $st <= $bajo ? 'rojo' : '' ?>"><?= numero($st) ?></b>en stock</div>
    <div><b><?= dinero($actual['precio']) ?></b>precio</div>
  </div>
</div>
