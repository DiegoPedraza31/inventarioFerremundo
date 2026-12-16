<?php
// Conexión PDO a MySQL. La primera vez crea la base de datos y la tabla.
function config(): array
{
    static $cfg = null;
    return $cfg ??= require __DIR__ . '/../config.php';
}

date_default_timezone_set(config()['zona_horaria'] ?? 'America/Bogota');

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = config();
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $dsn = "mysql:host={$c['db_host']};port={$c['db_port']};charset=utf8mb4";
    try {
        $pdo = new PDO("$dsn;dbname={$c['db_name']}", $c['db_user'], $c['db_pass'], $opts);
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) !== 1049) throw $e; // 1049 = la base de datos no existe
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], $opts);
        $pdo->exec("CREATE DATABASE `{$c['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci");
        $pdo->exec("USE `{$c['db_name']}`");
    }
    // Misma hora en MySQL y en PHP (para las fechas del historial)
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    crear_tablas($pdo);
    return $pdo;
}

function crear_tablas(PDO $pdo): void
{
    $sql = file_get_contents(__DIR__ . '/../sql/esquema.sql');
    // Solo los CREATE TABLE: la base de datos ya está seleccionada
    preg_match_all('/CREATE TABLE.*?;/s', $sql, $m);
    foreach ($m[0] as $tabla) $pdo->exec($tabla);
    // Lleva a la tabla categorias las que ya usan los productos (no cambia los productos)
    $pdo->exec("INSERT IGNORE INTO categorias (nombre) SELECT DISTINCT TRIM(categoria) FROM productos WHERE TRIM(categoria) <> ''");
}
