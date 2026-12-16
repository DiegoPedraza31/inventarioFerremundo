<?php
// Conexión PDO y creación automática del esquema.

function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config.php';
        // Permite cambiar la configuración sin tocar config.php (p. ej. en pruebas).
        $local = __DIR__ . '/../config.local.php';
        if (is_file($local)) {
            $cfg = array_merge($cfg, require $local);
        }
    }
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $c = config();
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if ($c['driver'] === 'sqlite') {
        $dir = dirname($c['sqlite']);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $c['sqlite'], null, null, $opts);
        $pdo->exec('CREATE TABLE IF NOT EXISTS productos (
            codigo TEXT PRIMARY KEY,
            nombre TEXT NOT NULL,
            descripcion TEXT NOT NULL DEFAULT \'\',
            categoria TEXT NOT NULL DEFAULT \'\',
            valor REAL NOT NULL DEFAULT 0,
            unidades INTEGER NOT NULL DEFAULT 0,
            actualizado TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']);
    $pdo = new PDO($dsn, $c['user'], $c['password'], $opts);
    $name = str_replace('`', '', $c['database']);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$name`");
    $pdo->exec('CREATE TABLE IF NOT EXISTS productos (
        codigo VARCHAR(64) NOT NULL PRIMARY KEY,
        nombre VARCHAR(200) NOT NULL,
        descripcion TEXT NOT NULL,
        categoria VARCHAR(100) NOT NULL DEFAULT \'\',
        valor DECIMAL(14,2) NOT NULL DEFAULT 0,
        unidades INT NOT NULL DEFAULT 0,
        actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_nombre (nombre),
        KEY idx_categoria (categoria)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    return $pdo;
}
