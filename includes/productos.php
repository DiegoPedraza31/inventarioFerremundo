<?php
function buscar_productos(string $q = ''): array
{
    if ($q === '') {
        return db()->query('SELECT * FROM productos ORDER BY codigo')->fetchAll();
    }
    $st = db()->prepare('SELECT * FROM productos WHERE codigo LIKE ? OR nombre LIKE ? OR categoria LIKE ? ORDER BY codigo');
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $st->execute([$like, $like, $like]);
    return $st->fetchAll();
}

function producto_por_codigo(string $codigo): ?array
{
    $st = db()->prepare('SELECT * FROM productos WHERE codigo = ?');
    $st->execute([$codigo]);
    return $st->fetch() ?: null;
}

function producto_por_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM productos WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function resumen(): array
{
    $bajo = (int)config()['stock_bajo'];
    $r = db()->query("SELECT COUNT(*) productos, COALESCE(SUM(stock),0) unidades,
        COALESCE(SUM(stock <= $bajo),0) bajo, COALESCE(SUM(GREATEST(stock,0) * precio),0) valor FROM productos")->fetch();
    return $r;
}

// Valida y normaliza los datos de un formulario. Devuelve [datos, error]
function leer_producto(array $in): array
{
    $p = [
        'codigo' => trim((string)($in['codigo'] ?? '')),
        'nombre' => trim((string)($in['nombre'] ?? '')),
        'categoria' => trim((string)($in['categoria'] ?? '')),
        'descripcion' => trim((string)($in['descripcion'] ?? '')),
    ];
    if ($p['codigo'] === '' || $p['nombre'] === '') return [$p, 'El código y el nombre son obligatorios.'];
    if (mb_strlen($p['codigo']) > 64) return [$p, 'El código no puede tener más de 64 caracteres.'];
    $precioTxt = trim((string)($in['precio'] ?? ''));
    $precio = leer_numero($precioTxt);
    $stock = leer_numero($in['stock'] ?? '');
    if ($precioTxt === '') return [$p, 'El precio es obligatorio.'];
    if ($precio === null || $precio <= 0) return [$p, 'El precio debe ser un número mayor que 0 (por ejemplo 28500 o 28.500).'];
    if ($stock === null || floor($stock) != $stock) return [$p, 'El stock debe ser un número entero.'];
    $p['precio'] = $precio;
    $p['stock'] = (int)$stock;
    return [$p, null];
}

// ---------- Categorías ----------
// Lista de categorías con cuántos productos tiene cada una
function categorias(): array
{
    return db()->query('SELECT c.nombre, COUNT(p.id) productos FROM categorias c
        LEFT JOIN productos p ON p.categoria = c.nombre GROUP BY c.id, c.nombre ORDER BY c.nombre')->fetchAll();
}

// Crea la categoría si no existe y devuelve el nombre guardado.
// Si ya hay una igual (sin importar mayúsculas ni tildes) devuelve la existente.
function asegurar_categoria(string $nombre): string
{
    $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
    if ($nombre === '') return '';
    $nombre = mb_substr($nombre, 0, 100);
    db()->prepare('INSERT IGNORE INTO categorias (nombre) VALUES (?)')->execute([$nombre]);
    $st = db()->prepare('SELECT nombre FROM categorias WHERE nombre = ?');
    $st->execute([$nombre]);
    return (string)$st->fetchColumn();
}

function crear_producto(array $p): void
{
    $p['categoria'] = asegurar_categoria($p['categoria']);
    $st = db()->prepare('INSERT INTO productos (codigo, nombre, categoria, descripcion, precio, stock)
        VALUES (:codigo, :nombre, :categoria, :descripcion, :precio, :stock)');
    $st->execute($p);
    if ($p['stock'] > 0) registrar_movimiento(['id' => (int)db()->lastInsertId()] + $p, 'entrada', $p['stock']);
}

function actualizar_producto(int $id, array $p): void
{
    $p['categoria'] = asegurar_categoria($p['categoria']);
    $st = db()->prepare('UPDATE productos SET codigo=:codigo, nombre=:nombre, categoria=:categoria,
        descripcion=:descripcion, precio=:precio, stock=:stock WHERE id=:id');
    $st->execute($p + ['id' => $id]);
}

function eliminar_producto(int $id): void
{
    db()->prepare('DELETE FROM productos WHERE id = ?')->execute([$id]);
}

// Suma o resta unidades sin dejar el stock en negativo y lo anota en el historial.
// Devuelve el producto actualizado, o null si no alcanza el stock.
function ajustar_stock(int $id, int $delta, string $tipo): ?array
{
    $pdo = db();
    $pdo->beginTransaction();
    $st = $pdo->prepare('UPDATE productos SET stock = stock + :d WHERE id = :id AND stock + :d2 >= 0');
    $st->execute(['d' => $delta, 'd2' => $delta, 'id' => $id]);
    if (!$st->rowCount()) { $pdo->rollBack(); return null; }
    $p = producto_por_id($id);
    registrar_movimiento($p, $tipo, $delta);
    $pdo->commit();
    return $p;
}

function registrar_movimiento(array $p, string $tipo, int $cantidad): void
{
    db()->prepare('INSERT INTO movimientos (producto_id, codigo, nombre, tipo, cantidad, stock_final) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$p['id'], $p['codigo'], $p['nombre'], $tipo, $cantidad, $p['stock']]);
}

// Movimientos de hoy de un tipo (entrada o salida), del más reciente al más antiguo
function movimientos_de_hoy(string $tipo, int $limite = 50): array
{
    $st = db()->prepare('SELECT * FROM movimientos WHERE tipo = ? AND fecha >= CURDATE() ORDER BY id DESC LIMIT ' . (int)$limite);
    $st->execute([$tipo]);
    return $st->fetchAll();
}

function unidades_de_hoy(string $tipo): int
{
    $st = db()->prepare('SELECT COALESCE(SUM(ABS(cantidad)),0) FROM movimientos WHERE tipo = ? AND fecha >= CURDATE()');
    $st->execute([$tipo]);
    return (int)$st->fetchColumn();
}

function es_duplicado(PDOException $e): bool
{
    return (int)($e->errorInfo[1] ?? 0) === 1062;
}

// ---------- CSV ----------
const ENCABEZADOS = [
    'codigo' => 'codigo', 'code' => 'codigo', 'codigodebarras' => 'codigo',
    'nombre' => 'nombre', 'name' => 'nombre', 'producto' => 'nombre',
    'categoria' => 'categoria', 'category' => 'categoria',
    'descripcion' => 'descripcion', 'description' => 'descripcion', 'desc' => 'descripcion',
    'valor' => 'precio', 'valorunitario' => 'precio', 'precio' => 'precio', 'price' => 'precio', 'precioivaincl' => 'precio',
    'unidades' => 'stock', 'stock' => 'stock', 'cantidad' => 'stock', 'existencias' => 'stock', 'unidadesenstock' => 'stock',
];

function normalizar_encabezado(string $h): string
{
    $h = strtr(mb_strtolower(trim($h)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    return preg_replace('/[^a-z]/', '', $h);
}

// Lee un archivo CSV y separa las filas en nuevas, existentes, repetidas y con errores
function analizar_csv(string $ruta): array
{
    $texto = file_get_contents($ruta);
    $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);
    if (!mb_check_encoding($texto, 'UTF-8')) $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    $primera = strtok($texto, "\r\n");
    $sep = ',';
    foreach ([';', "\t"] as $s) if (substr_count($primera, $s) > substr_count($primera, $sep)) $sep = $s;

    $f = fopen('php://temp', 'r+');
    fwrite($f, $texto);
    rewind($f);
    $cab = fgetcsv($f, null, $sep, '"', '');
    if (!$cab) throw new RuntimeException('El archivo está vacío.');
    $mapa = array_map(fn($h) => ENCABEZADOS[normalizar_encabezado((string)$h)] ?? null, $cab);
    if (!in_array('codigo', $mapa, true) || !in_array('nombre', $mapa, true)) {
        throw new RuntimeException('No se encontraron las columnas "codigo" y "nombre" en la primera fila.');
    }
    $res = ['nuevos' => [], 'existen' => [], 'repetidos' => [], 'errores' => []];
    $vistos = [];
    $linea = 1;
    while (($fila = fgetcsv($f, null, $sep, '"', '')) !== false) {
        $linea++;
        if (!array_filter($fila, fn($v) => trim((string)$v) !== '')) continue;
        $datos = [];
        foreach ($mapa as $j => $k) if ($k) $datos[$k] = $fila[$j] ?? '';
        [$p, $err] = leer_producto($datos);
        if ($err) { $res['errores'][] = "Línea $linea: $err"; continue; }
        if (isset($vistos[$p['codigo']])) { $res['repetidos'][] = "Línea $linea: el código {$p['codigo']} ya aparece en la línea {$vistos[$p['codigo']]}"; continue; }
        $vistos[$p['codigo']] = $linea;
        $res[producto_por_codigo($p['codigo']) ? 'existen' : 'nuevos'][] = $p;
    }
    fclose($f);
    return $res;
}
