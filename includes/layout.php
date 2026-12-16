<?php
$iconos = [
    'consultar' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'agregar' => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="M12 9v6M9 12h6"/>',
    'salida' => '<path d="M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5"/><path d="M3 12h11M10 8l4 4-4 4"/>',
];
$subtitulos = [
    'consultar' => 'Busca productos, revisa el stock y edita',
    'agregar' => 'Productos nuevos y entrada de mercancía',
    'salida' => 'Descuenta unidades del inventario',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ferremundo · <?= e($vistas[$vista]) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400..800&display=swap" rel="stylesheet">
<script>
// La animación completa del menú se ve una vez por sesión; al cambiar de vista solo se revela la opción activa
try { if (sessionStorage.getItem('menuVisto')) document.documentElement.classList.add('menu-visto'); else sessionStorage.setItem('menuVisto', '1'); } catch (e) {}
</script>
<link rel="stylesheet" href="assets/estilos.css?v=<?= filemtime(__DIR__ . '/../assets/estilos.css') ?>">
</head>
<body class="vista-<?= e($vista) ?>">
<aside class="lateral" id="lateral" aria-label="Menú principal">
  <div class="marca">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="Ferremundo Constructor">
    <?php else: ?><span class="marca-txt">FERREMUNDO<small>CONSTRUCTOR</small></span><?php endif; ?>
  </div>
  <p class="menu-tit">MENÚ</p>
  <nav>
    <?php $i = 0; foreach ($vistas as $k => $t): $i++; ?>
      <a href="?vista=<?= $k ?>" title="<?= e($t) ?>" style="--i:<?= $i ?>" class="<?= $vista === $k ? 'activo' : '' ?>" <?= $vista === $k ? 'aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $iconos[$k] ?></svg>
        <span><?= e($t) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <p class="pie-lateral">Inventario Ferremundo</p>
</aside>
<div class="velo" id="velo" hidden></div>

<div class="principal">
  <header class="cabecera">
    <button type="button" class="abrir-menu" id="abrirMenu" aria-controls="lateral" aria-expanded="false" aria-label="Abrir menú">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div>
      <h1><?= e($vistas[$vista]) ?></h1>
      <p><?= e(fecha_larga()) ?> · <?= e($subtitulos[$vista]) ?></p>
    </div>
  </header>

  <main class="contenido" id="contenido"<?= $sonido ? ' data-sonido="' . e($sonido) . '"' : '' ?>>
    <?php if ($aviso): ?>
      <p class="aviso <?= $aviso['tipo'] === 'error' ? 'error' : '' ?>" role="status"><?= e($aviso['texto']) ?></p>
    <?php endif; ?>
    <?php require __DIR__ . "/vistas/$vista.php"; ?>
  </main>
</div>

<datalist id="codigos">
  <?php foreach ($todos as $p): ?><option value="<?= e($p['codigo']) ?>"><?= e($p['nombre']) ?> (<?= (int)$p['stock'] ?>)</option><?php endforeach; ?>
</datalist>
<datalist id="categorias">
  <?php foreach ($categorias as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
</datalist>

<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>
</html>
