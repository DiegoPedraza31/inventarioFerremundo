<?php
// Descarga el inventario como CSV (UTF-8 con BOM para que Excel muestre bien las tildes).
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/productos.php';

$productos = buscar_productos();
usort($productos, fn($a, $b) => strnatcasecmp($a['codigo'], $b['codigo']));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inventario-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['codigo', 'nombre', 'categoria', 'descripcion', 'valor', 'unidades'], ',', '"', '', "\r\n");
foreach ($productos as $p) {
    $precio = (float)$p['precio'];
    fputcsv($out, [$p['codigo'], $p['nombre'], $p['categoria'], $p['descripcion'],
        fmod($precio, 1) == 0 ? (int)$precio : $precio, $p['stock']], ',', '"', '', "\r\n");
}
fclose($out);
