<?php
// API JSON del inventario. Todas las acciones de escritura van por POST.
//   GET  api.php?accion=listar
//   GET  api.php?accion=buscar&codigo=...
//   POST api.php?accion=crear | editar     (codigo, nombre, descripcion, categoria, valor, unidades)
//   POST api.php?accion=eliminar           (codigo)
//   POST api.php?accion=ajustar            (codigo, delta)
//   POST api.php?accion=importar           (archivo, existentes=omitir|actualizar, simular=1|0)
require_once __DIR__ . '/includes/productos.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$accion = $_GET['accion'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$escritura = ['crear', 'editar', 'eliminar', 'ajustar', 'importar'];

if (in_array($accion, $escritura, true) && $metodo !== 'POST') {
    responder(['error' => 'Método no permitido.'], 405);
}

try {
    switch ($accion) {
        case 'listar':
            responder(['productos' => productos_todos()]);

        case 'buscar':
            $p = producto_buscar(trim((string) ($_GET['codigo'] ?? '')));
            responder(['producto' => $p]);

        case 'crear':
        case 'editar':
            [$p, $err] = producto_validar($_POST);
            if ($err) {
                responder(['error' => $err], 422);
            }
            $existe = producto_buscar($p['codigo']) !== null;
            if ($accion === 'crear' && $existe) {
                responder(['error' => 'Ya existe un producto con ese código.'], 409);
            }
            if ($accion === 'editar' && !$existe) {
                responder(['error' => 'Producto no encontrado.'], 404);
            }
            producto_guardar($p);
            responder(['producto' => $p]);

        case 'eliminar':
            $ok = producto_eliminar(trim((string) ($_POST['codigo'] ?? '')));
            responder($ok ? ['ok' => true] : ['error' => 'Producto no encontrado.'], $ok ? 200 : 404);

        case 'ajustar':
            $delta = filter_var($_POST['delta'] ?? null, FILTER_VALIDATE_INT);
            if ($delta === false || $delta === 0) {
                responder(['error' => 'Cantidad no válida.'], 422);
            }
            [$p, $err] = producto_ajustar(trim((string) ($_POST['codigo'] ?? '')), $delta);
            if ($err) {
                responder(['error' => $err, 'producto' => $p], $p ? 409 : 404);
            }
            responder(['producto' => $p]);

        case 'importar':
            $f = $_FILES['archivo'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                responder(['error' => 'No se recibió el archivo.'], 422);
            }
            $r = csv_analizar(file_get_contents($f['tmp_name']));
            if (($_POST['simular'] ?? '1') === '1') {
                responder(['analisis' => [
                    'nuevos'     => count($r['nuevos']),
                    'existentes' => array_map(fn($p) => ['codigo' => $p['codigo'], 'nombre' => $p['nombre']], $r['existentes']),
                    'repetidos'  => $r['repetidos'],
                    'errores'    => $r['errores'],
                ]]);
            }
            $lista = $r['nuevos'];
            if (($_POST['existentes'] ?? 'omitir') === 'actualizar') {
                $lista = array_merge($lista, $r['existentes']);
            }
            $pdo = db();
            $pdo->beginTransaction();
            foreach ($lista as $p) {
                producto_guardar($p);
            }
            $pdo->commit();
            responder(['importados' => count($lista)]);

        default:
            responder(['error' => 'Acción desconocida.'], 400);
    }
} catch (RuntimeException $e) {
    responder(['error' => $e->getMessage()], 422);
} catch (PDOException $e) {
    error_log('inventario: ' . $e->getMessage());
    responder(['error' => 'Error de base de datos. Revisa que MySQL esté encendido en WAMP y los datos de config.php.'], 500);
}
