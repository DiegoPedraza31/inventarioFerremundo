<?php
// Descarga el inventario como CSV (UTF-8 con BOM para que Excel muestre bien las tildes).
require_once __DIR__ . '/includes/productos.php';

$productos = productos_todos();
usort($productos, fn($a, $b) => strnatcasecmp($a['codigo'], $b['codigo']));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inventario-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['codigo', 'nombre', 'descripcion', 'categoria', 'valor', 'unidades'], ',', '"', '', "\r\n");
foreach ($productos as $p) {
    fputcsv($out, [$p['codigo'], $p['nombre'], $p['descripcion'], $p['categoria'], $p['valor'], $p['unidades']], ',', '"', '', "\r\n");
}
fclose($out);
