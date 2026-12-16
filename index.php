<?php
session_start();
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/funciones.php';
require __DIR__ . '/includes/productos.php';

$modos = ['ver' => 'Consultar', 'entrada' => 'Entrada +1', 'salida' => 'Salida −1'];
$modo = $_SESSION['modo'] ?? 'ver';

try {
    db();
} catch (PDOException $e) {
    http_response_code(500);
    $errorDb = $e->getMessage();
    require __DIR__ . '/includes/error_db.php';
    exit;
}

// ---------- Acciones (POST → redirección) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $accion = $_POST['accion'] ?? '';
    $q = (string)($_POST['q'] ?? '');
    $volverA = $q !== '' ? ['q' => $q] : [];

    switch ($accion) {
        case 'modo':
            $_SESSION['modo'] = isset($modos[$_POST['modo'] ?? '']) ? $_POST['modo'] : 'ver';
            volver($volverA);

        case 'escanear':
            $codigo = trim((string)($_POST['codigo'] ?? ''));
            if ($codigo === '') volver($volverA);
            $p = producto_por_codigo($codigo);
            if (!$p) {
                aviso("El código $codigo no está registrado. Completa los datos para crearlo.", 'error');
                volver(['nuevo' => $codigo]);
            }
            if ($modo !== 'ver') {
                $delta = $modo === 'entrada' ? 1 : -1;
                $n = ajustar_stock((int)$p['id'], $delta);
                $n ? aviso(($delta > 0 ? '+1' : '−1') . " {$p['nombre']}: ahora hay {$n['stock']} unidades.")
                   : aviso("Sin stock suficiente de {$p['nombre']}: hay {$p['stock']}.", 'error');
            }
            volver(['ver' => $codigo] + $volverA);

        case 'agregar':
            [$p, $err] = leer_producto($_POST);
            if ($err) { $_SESSION['form'] = $p; aviso($err, 'error'); volver($volverA); }
            try {
                crear_producto($p);
                aviso("Producto {$p['codigo']} agregado.");
                volver(['ver' => $p['codigo']] + $volverA);
            } catch (PDOException $e) {
                if (!es_duplicado($e)) throw $e;
                $_SESSION['form'] = $p;
                aviso("Ya existe un producto con el código {$p['codigo']}.", 'error');
                volver($volverA);
            }

        case 'editar':
            $id = (int)($_POST['id'] ?? 0);
            [$p, $err] = leer_producto($_POST);
            if ($err) { aviso($err, 'error'); volver($volverA); }
            try {
                actualizar_producto($id, $p);
                aviso("Producto {$p['codigo']} guardado.");
            } catch (PDOException $e) {
                if (!es_duplicado($e)) throw $e;
                aviso("Ya existe otro producto con el código {$p['codigo']}.", 'error');
            }
            volver($volverA);

        case 'eliminar':
            $p = producto_por_id((int)($_POST['id'] ?? 0));
            if ($p) { eliminar_producto((int)$p['id']); aviso("Producto {$p['codigo']} eliminado."); }
            volver($volverA);

        case 'ajustar':
            $p = producto_por_id((int)($_POST['id'] ?? 0));
            $delta = trim((string)($_POST['cantidad'] ?? '')) !== '' ? (int)$_POST['cantidad'] : (int)($_POST['delta'] ?? 0);
            if ($p && $delta) {
                $n = ajustar_stock((int)$p['id'], $delta);
                $n ? aviso(($delta > 0 ? '+' : '') . "$delta unidades → {$n['stock']}.")
                   : aviso("Sin stock suficiente: hay {$p['stock']}.", 'error');
            }
            volver(['ver' => $p['codigo'] ?? ''] + $volverA);

        case 'importar':
            if (empty($_FILES['archivo']['tmp_name']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
                aviso('Elige un archivo CSV para importar.', 'error');
                volver();
            }
            try {
                $_SESSION['importacion'] = analizar_csv($_FILES['archivo']['tmp_name']) + ['archivo' => $_FILES['archivo']['name']];
            } catch (RuntimeException $e) {
                aviso($e->getMessage(), 'error');
            }
            volver();

        case 'confirmar_importacion':
            $imp = $_SESSION['importacion'] ?? null;
            unset($_SESSION['importacion']);
            if (!$imp) volver();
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
            volver();

        case 'cancelar_importacion':
            unset($_SESSION['importacion']);
            volver();
    }
    volver($volverA);
}

// ---------- Datos para la vista ----------
$q = trim((string)($_GET['q'] ?? ''));
$productos = buscar_productos($q);
$res = resumen();
$bajo = (int)config()['stock_bajo'];
$aviso = tomar_aviso();
$form = $_SESSION['form'] ?? ['codigo' => (string)($_GET['nuevo'] ?? '')];
unset($_SESSION['form']);
$verCodigo = (string)($_GET['ver'] ?? '');
$actual = $verCodigo !== '' ? producto_por_codigo($verCodigo) : null;
$importacion = $_SESSION['importacion'] ?? null;
$logo = file_exists(__DIR__ . '/img/logo.png') ? 'img/logo.png' : null;

require __DIR__ . '/includes/vista_inventario.php';
