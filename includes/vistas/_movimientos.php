<?php /** Tabla de movimientos de hoy. Usa $movs, $tituloMovs, $vacioMovs */ ?>
<section class="panel revelar">
  <div class="encabezado">
    <h2 class="titulo"><?= e($tituloMovs) ?></h2>
    <span class="chip"><?= numero($totalHoy) ?> unidades hoy</span>
  </div>
  <div class="tabla-cont">
    <table>
      <thead><tr><th>Hora</th><th>Código</th><th>Producto</th><th class="n">Cantidad</th><th class="n">Stock final</th></tr></thead>
      <tbody>
      <?php foreach ($movs as $m): ?>
        <tr>
          <td class="mut"><?= e(hora($m['fecha'])) ?></td>
          <td><a href="?<?= e(http_build_query(['vista' => 'consultar', 'ver' => $m['codigo']])) ?>"><?= e($m['codigo']) ?></a></td>
          <td><?= e($m['nombre']) ?></td>
          <td class="n"><span class="insignia <?= $m['cantidad'] < 0 ? 'baja' : '' ?>"><?= $m['cantidad'] > 0 ? '+' : '−' ?><?= numero(abs($m['cantidad'])) ?></span></td>
          <td class="n"><?= numero($m['stock_final']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$movs): ?><p class="mut vacio"><?= e($vacioMovs) ?></p><?php endif; ?>
  </div>
</section>
