<?php
session_start();
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/funciones.php';
require __DIR__ . '/includes/productos.php';

// Las tres vistas del menú lateral
$vistas = [
    'consultar' => 'Consultar',
    'agregar' => 'Agregar',
    'salida' => 'Salida de productos',
];
$vista = $_GET['vista'] ?? 'consultar';
if (!isset($vistas[$vista])) $vista = 'consultar';

try {
    db();
} catch (PDOException $e) {
    http_response_code(500);
    $errorDb = $e->getMessage();
    require __DIR__ . '/includes/error_db.php';
    exit;
}

// Lee una cantidad positiva (por defecto 1)
function cantidad_post(): int
{
    $n = leer_numero($_POST['cantidad'] ?? '1');
    return $n === null || $n < 1 || floor($n) != $n ? 0 : (int)$n;
}

// ---------- Acciones (POST → redirección) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $accion = $_POST['accion'] ?? '';
    $vista = isset($vistas[$_POST['vista'] ?? '']) ? $_POST['vista'] : $vista;
    $q = (string)($_POST['q'] ?? '');
    $base = ['vista' => $vista, 'q' => $q];

    switch ($accion) {
        // Crea una categoría desde el selector (responde JSON, sin recargar)
        case 'crear_categoria':
            header('Content-Type: application/json; charset=utf-8');
            $nombre = asegurar_categoria((string)($_POST['nombre'] ?? ''));
            echo json_encode($nombre === '' ? ['ok' => false, 'error' => 'Escribe el nombre de la categoría.'] : ['ok' => true, 'nombre' => $nombre], JSON_UNESCAPED_UNICODE);
            exit;

        // Consultar: busca el código y muestra la ficha
        case 'consultar':
            $codigo = trim((string)($_POST['codigo'] ?? ''));
            if ($codigo === '') volver($base);
            // Si no existe, se queda en Consultar y muestra "Producto no registrado"
            sonido(producto_por_codigo($codigo) ? 'consulta' : 'error');
            volver($base + ['ver' => $codigo]);

        // Agregar: entrada de mercancía de un producto que ya existe
        case 'entrada':
            $codigo = trim((string)($_POST['codigo'] ?? ''));
            $n = cantidad_post();
            if ($codigo === '') volver($base);
            if (!$n) { aviso('La cantidad debe ser un número entero mayor que 0.', 'error'); volver($base); }
            $p = producto_por_codigo($codigo);
            if (!$p) {
                // En Agregar es normal que el código sea nuevo: se avisa como información, no como error
                sonido('consulta');
                volver(['vista' => 'agregar', 'nuevo' => $codigo, 'cantidad' => $n]);
            }
            $act = ajustar_stock((int)$p['id'], $n, 'entrada');
            aviso("Entrada registrada: +$n {$p['nombre']}. Ahora hay {$act['stock']}.", 'ok', 'entrada');
            volver(['vista' => 'agregar', 'ultimo' => $codigo]);

        // Salida de productos
        case 'salida':
            $codigo = trim((string)($_POST['codigo'] ?? ''));
            $n = cantidad_post();
            if ($codigo === '') volver($base);
            if (!$n) { aviso('La cantidad debe ser un número entero mayor que 0.', 'error'); volver(['vista' => 'salida', 'codigo' => $codigo]); }
            $p = producto_por_codigo($codigo);
            if (!$p) { aviso("El código $codigo no está registrado.", 'error'); volver(['vista' => 'salida']); }
            $act = ajustar_stock((int)$p['id'], -$n, 'salida');
            if (!$act) {
                aviso("No hay stock suficiente de {$p['nombre']}: hay {$p['stock']} y quieres sacar $n.", 'error');
                volver(['vista' => 'salida', 'ultimo' => $codigo]);
            }
            aviso("Salida registrada: −$n {$p['nombre']}. Quedan {$act['stock']}.", 'ok', 'salida');
            volver(['vista' => 'salida', 'ultimo' => $codigo]);

        case 'agregar':
            [$p, $err] = leer_producto($_POST);
            if ($err) { $_SESSION['form'] = $p + $_POST; aviso($err, 'error'); volver(['vista' => 'agregar']); }
            try {
                crear_producto($p);
                aviso("Producto {$p['codigo']} agregado.", 'ok', 'entrada');
                volver(['vista' => 'agregar', 'ultimo' => $p['codigo']]);
            } catch (PDOException $e) {
                if (!es_duplicado($e)) throw $e;
                $_SESSION['form'] = $p;
                aviso("Ya existe un producto con el código {$p['codigo']}. Usa \"Entrada de mercancía\" para sumarle unidades.", 'error');
                volver(['vista' => 'agregar']);
            }

        case 'editar':
            $id = (int)($_POST['id'] ?? 0);
            [$p, $err] = leer_producto($_POST);
            if ($err) { aviso($err, 'error'); volver($base); }
            $antes = producto_por_id($id);
            try {
                actualizar_producto($id, $p);
                if ($antes && (int)$antes['stock'] !== $p['stock']) {
                    registrar_movimiento(['id' => $id] + $p, 'ajuste', $p['stock'] - (int)$antes['stock']);
                }
                aviso("Producto {$p['codigo']} guardado.");
            } catch (PDOException $e) {
                if (!es_duplicado($e)) throw $e;
                aviso("Ya existe otro producto con el código {$p['codigo']}.", 'error');
            }
            volver($base + (!empty($_POST['ver']) ? ['ver' => $p['codigo']] : []));

        case 'eliminar':
            $p = producto_por_id((int)($_POST['id'] ?? 0));
            if ($p) { eliminar_producto((int)$p['id']); aviso("Producto {$p['codigo']} eliminado.", 'ok', 'salida'); }
            volver($base);

        // Ajuste rápido desde la ficha (−1, +1 o una cantidad)
        case 'ajustar':
            $p = producto_por_id((int)($_POST['id'] ?? 0));
            $delta = trim((string)($_POST['cantidad'] ?? '')) !== '' ? (int)$_POST['cantidad'] : (int)($_POST['delta'] ?? 0);
            if ($p && $delta) {
                $act = ajustar_stock((int)$p['id'], $delta, 'ajuste');
                $act ? aviso(($delta > 0 ? '+' : '') . "$delta unidades → {$act['stock']}.", 'ok', $delta > 0 ? 'entrada' : 'salida')
                     : aviso("Sin stock suficiente: hay {$p['stock']}.", 'error');
            }
            volver($base + ['ver' => $p['codigo'] ?? '']);

        case 'importar':
            if (empty($_FILES['archivo']['tmp_name']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
                aviso('Elige un archivo CSV para importar.', 'error');
                volver(['vista' => 'agregar']);
            }
            try {
                $_SESSION['importacion'] = analizar_csv($_FILES['archivo']['tmp_name']) + ['archivo' => $_FILES['archivo']['name']];
            } catch (RuntimeException $e) {
                aviso($e->getMessage(), 'error');
            }
            volver(['vista' => 'agregar']);

        case 'confirmar_importacion':
            $imp = $_SESSION['importacion'] ?? null;
            unset($_SESSION['importacion']);
            if (!$imp) volver(['vista' => 'agregar']);
            $actualizar = ($_POST['existentes'] ?? '') === 'actualizar';
            $pdo = db();
            $pdo->beginTransaction();
            foreach ($imp['nuevos'] as $p) {
                try { crear_producto($p); } catch (PDOException $e) { if (!es_duplicado($e)) throw $e; }
            }
            if ($actualizar) {
                foreach ($imp['existen'] as $p) {
                    $act = producto_por_codigo($p['codigo']);
                    if ($act) actualizar_producto((int)$act['id'], $p);
                }
            }
            $pdo->commit();
            $n = count($imp['nuevos']) + ($actualizar ? count($imp['existen']) : 0);
            aviso("Importación lista: $n producto" . ($n === 1 ? '' : 's') . ' guardado' . ($n === 1 ? '' : 's') . '.');
            volver(['vista' => 'agregar']);

        case 'cancelar_importacion':
            unset($_SESSION['importacion']);
            volver(['vista' => 'agregar']);
    }
    volver($base);
}

// ---------- Datos comunes ----------
$q = trim((string)($_GET['q'] ?? ''));
$bajo = (int)config()['stock_bajo'];
$aviso = tomar_aviso();
$sonido = tomar_sonido();
$logo = file_exists(__DIR__ . '/img/logo.png') ? 'img/logo.png' : null;
$todos = buscar_productos();
$categorias = categorias();

// ---------- Datos de cada vista ----------
switch ($vista) {
    case 'consultar':
        $productos = $q === '' ? $todos : buscar_productos($q);
        $res = resumen();
        $verCodigo = (string)($_GET['ver'] ?? '');
        $actual = $verCodigo !== '' ? producto_por_codigo($verCodigo) : null;
        break;
    case 'agregar':
        $form = $_SESSION['form'] ?? ['codigo' => (string)($_GET['nuevo'] ?? ''), 'stock' => (string)($_GET['cantidad'] ?? '')];
        unset($_SESSION['form']);
        $importacion = $_SESSION['importacion'] ?? null;
        $ultimo = isset($_GET['ultimo']) ? producto_por_codigo((string)$_GET['ultimo']) : null;
        $movs = movimientos_de_hoy('entrada');
        $totalHoy = unidades_de_hoy('entrada');
        break;
    case 'salida':
        $ultimo = isset($_GET['ultimo']) ? producto_por_codigo((string)$_GET['ultimo']) : null;
        $prefijo = (string)($_GET['codigo'] ?? '');
        $movs = movimientos_de_hoy('salida');
        $totalHoy = unidades_de_hoy('salida');
        break;
}

require __DIR__ . '/includes/layout.php';
