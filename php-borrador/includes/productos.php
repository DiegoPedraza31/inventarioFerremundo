<?php
// Acceso a datos de productos y utilidades CSV.
require_once __DIR__ . '/db.php';

function producto_fila(array $r): array
{
    return [
        'codigo'      => (string) $r['codigo'],
        'nombre'      => (string) $r['nombre'],
        'descripcion' => (string) $r['descripcion'],
        'categoria'   => (string) $r['categoria'],
        'valor'       => (float) $r['valor'],
        'unidades'    => (int) $r['unidades'],
    ];
}

function productos_todos(): array
{
    $rows = db()->query('SELECT codigo, nombre, descripcion, categoria, valor, unidades FROM productos ORDER BY nombre')->fetchAll();
    return array_map('producto_fila', $rows);
}

function producto_buscar(string $codigo): ?array
{
    $st = db()->prepare('SELECT codigo, nombre, descripcion, categoria, valor, unidades FROM productos WHERE codigo = ?');
    $st->execute([$codigo]);
    $r = $st->fetch();
    return $r ? producto_fila($r) : null;
}

/** Valida y normaliza los datos recibidos. Devuelve [producto, error]. */
function producto_validar(array $in): array
{
    $p = [
        'codigo'      => trim((string) ($in['codigo'] ?? '')),
        'nombre'      => trim((string) ($in['nombre'] ?? '')),
        'descripcion' => trim((string) ($in['descripcion'] ?? '')),
        'categoria'   => trim((string) ($in['categoria'] ?? '')),
    ];
    if ($p['codigo'] === '' || $p['nombre'] === '') {
        return [null, 'Código y nombre son obligatorios.'];
    }
    if (mb_strlen($p['codigo']) > 64) {
        return [null, 'El código no puede tener más de 64 caracteres.'];
    }
    if (mb_strlen($p['nombre']) > 200) {
        return [null, 'El nombre no puede tener más de 200 caracteres.'];
    }
    $valor = parse_num($in['valor'] ?? 0);
    if (is_nan($valor) || $valor < 0) {
        return [null, 'El valor no es válido.'];
    }
    $unidades = parse_num($in['unidades'] ?? 0);
    if (is_nan($unidades) || floor($unidades) != $unidades) {
        return [null, 'Las unidades deben ser un número entero.'];
    }
    $p['valor'] = round($valor, 2);
    $p['unidades'] = (int) $unidades;
    return [$p, null];
}

function producto_guardar(array $p): void
{
    $pdo = db();
    $existe = $pdo->prepare('SELECT 1 FROM productos WHERE codigo = ?');
    $existe->execute([$p['codigo']]);
    if ($existe->fetchColumn()) {
        $st = $pdo->prepare('UPDATE productos SET nombre = ?, descripcion = ?, categoria = ?, valor = ?, unidades = ?, actualizado = CURRENT_TIMESTAMP WHERE codigo = ?');
        $st->execute([$p['nombre'], $p['descripcion'], $p['categoria'], $p['valor'], $p['unidades'], $p['codigo']]);
    } else {
        $st = $pdo->prepare('INSERT INTO productos (codigo, nombre, descripcion, categoria, valor, unidades) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$p['codigo'], $p['nombre'], $p['descripcion'], $p['categoria'], $p['valor'], $p['unidades']]);
    }
}

function producto_eliminar(string $codigo): bool
{
    $st = db()->prepare('DELETE FROM productos WHERE codigo = ?');
    $st->execute([$codigo]);
    return $st->rowCount() > 0;
}

/** Suma o resta unidades sin dejar el stock en negativo. Devuelve [producto, error]. */
function producto_ajustar(string $codigo, int $delta): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $sql = 'SELECT codigo, nombre, descripcion, categoria, valor, unidades FROM productos WHERE codigo = ?';
        if (config()['driver'] === 'mysql') {
            $sql .= ' FOR UPDATE';
        }
        $st = $pdo->prepare($sql);
        $st->execute([$codigo]);
        $r = $st->fetch();
        if (!$r) {
            $pdo->rollBack();
            return [null, 'Producto no encontrado.'];
        }
        $p = producto_fila($r);
        $nuevo = $p['unidades'] + $delta;
        if ($nuevo < 0) {
            $pdo->rollBack();
            return [$p, 'Sin stock suficiente: hay ' . $p['unidades'] . '.'];
        }
        $pdo->prepare('UPDATE productos SET unidades = ?, actualizado = CURRENT_TIMESTAMP WHERE codigo = ?')->execute([$nuevo, $codigo]);
        $pdo->commit();
        $p['unidades'] = $nuevo;
        return [$p, null];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// ---------- CSV ----------

/** Acepta 1500 · 1.500 · 1,500.50 · 1.500,50 · $ 2.000. Devuelve NAN si no es un número. */
function parse_num($v): float
{
    if (is_int($v) || is_float($v)) {
        return (float) $v;
    }
    $t = preg_replace('/[\s$]/u', '', (string) $v);
    if ($t === '') {
        return 0.0;
    }
    $lc = strrpos($t, ',');
    $ld = strrpos($t, '.');
    if ($lc !== false && $ld !== false) {
        $t = $lc > $ld ? str_replace(',', '.', str_replace('.', '', $t)) : str_replace(',', '', $t);
    } elseif ($lc !== false) {
        $t = preg_match('/^-?\d{1,3}(,\d{3})+$/', $t) ? str_replace(',', '', $t) : str_replace(',', '.', $t);
    } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $t)) {
        $t = str_replace('.', '', $t);
    }
    return preg_match('/^-?\d*\.?\d+$/', $t) ? (float) $t : NAN;
}

/** Lee un CSV (RFC 4180) detectando el separador: coma, punto y coma o tabulador. */
function csv_leer(string $text): array
{
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    if (!mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
    $first = strtok($text, "\r\n") ?: '';
    $sep = ',';
    foreach ([';', "\t"] as $c) {
        if (substr_count($first, $c) > substr_count($first, $sep)) {
            $sep = $c;
        }
    }
    $rows = [];
    $row = [];
    $f = '';
    $inQ = false;
    $n = strlen($text);
    for ($i = 0; $i < $n; $i++) {
        $c = $text[$i];
        if ($inQ) {
            if ($c === '"') {
                if ($i + 1 < $n && $text[$i + 1] === '"') {
                    $f .= '"';
                    $i++;
                } else {
                    $inQ = false;
                }
            } else {
                $f .= $c;
            }
            continue;
        }
        if ($c === '"') {
            $inQ = true;
        } elseif ($c === $sep) {
            $row[] = $f;
            $f = '';
        } elseif ($c === "\r" || $c === "\n") {
            $row[] = $f;
            $rows[] = $row;
            $row = [];
            $f = '';
            if ($c === "\r" && $i + 1 < $n && $text[$i + 1] === "\n") {
                $i++;
            }
        } else {
            $f .= $c;
        }
    }
    if ($f !== '' || $row) {
        $row[] = $f;
        $rows[] = $row;
    }
    return array_values(array_filter($rows, fn($r) => trim(implode('', $r)) !== ''));
}

function csv_encabezado(string $h): ?string
{
    $h = mb_strtolower(trim($h));
    $h = strtr($h, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
    $h = preg_replace('/[^a-z]/', '', $h);
    $map = [
        'codigo' => 'codigo', 'code' => 'codigo', 'codigodebarras' => 'codigo',
        'nombre' => 'nombre', 'name' => 'nombre', 'producto' => 'nombre',
        'descripcion' => 'descripcion', 'description' => 'descripcion', 'desc' => 'descripcion',
        'categoria' => 'categoria', 'category' => 'categoria',
        'valor' => 'valor', 'valorunitario' => 'valor', 'precio' => 'valor', 'price' => 'valor', 'precioivaincl' => 'valor',
        'unidades' => 'unidades', 'stock' => 'unidades', 'cantidad' => 'unidades', 'existencias' => 'unidades', 'unidadesenstock' => 'unidades',
    ];
    return $map[$h] ?? null;
}

/** Clasifica las filas del CSV en nuevos, existentes, repetidos y con errores. */
function csv_analizar(string $text): array
{
    $rows = csv_leer($text);
    if (!$rows) {
        throw new RuntimeException('El archivo está vacío.');
    }
    $map = array_map('csv_encabezado', $rows[0]);
    if (!in_array('codigo', $map, true) || !in_array('nombre', $map, true)) {
        throw new RuntimeException('No se encontraron las columnas "codigo" y "nombre" en la primera fila.');
    }
    $existentes = array_flip(array_column(productos_todos(), 'codigo'));
    $out = ['nuevos' => [], 'existentes' => [], 'repetidos' => [], 'errores' => []];
    $vistos = [];
    foreach (array_slice($rows, 1) as $k => $r) {
        $linea = $k + 2;
        $in = [];
        foreach ($map as $j => $key) {
            if ($key) {
                $in[$key] = trim($r[$j] ?? '');
            }
        }
        $codigo = $in['codigo'] ?? '';
        if (isset($in['valor']) && $in['valor'] !== '' && (is_nan(parse_num($in['valor'])) || parse_num($in['valor']) < 0)) {
            $out['errores'][] = ['linea' => $linea, 'codigo' => $codigo, 'detalle' => 'Valor no válido: "' . $in['valor'] . '"'];
            continue;
        }
        [$p, $err] = producto_validar($in);
        if ($err) {
            $detalle = $codigo === '' ? 'Falta el código' : (($in['nombre'] ?? '') === '' ? 'Falta el nombre' : 'Unidades no válidas: "' . ($in['unidades'] ?? '') . '"');
            $out['errores'][] = ['linea' => $linea, 'codigo' => $codigo, 'detalle' => $detalle];
            continue;
        }
        if (isset($vistos[$p['codigo']])) {
            $out['repetidos'][] = ['linea' => $linea, 'codigo' => $p['codigo'], 'detalle' => 'Código repetido (ya aparece en la línea ' . $vistos[$p['codigo']] . ')'];
            continue;
        }
        $vistos[$p['codigo']] = $linea;
        $out[isset($existentes[$p['codigo']]) ? 'existentes' : 'nuevos'][] = $p;
    }
    return $out;
}
