<?php
// Configuración de la base de datos.
// Valores por defecto de WAMP: usuario "root" sin contraseña en localhost.
// La base de datos y la tabla se crean solas la primera vez que se abre la app.
return [
    'driver'   => 'mysql',          // 'mysql' (WAMP) o 'sqlite' (solo para pruebas)
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'database' => 'inventario_ferremundo',
    'user'     => 'root',
    'password' => '',
    'sqlite'   => __DIR__ . '/data/inventario.sqlite',
    'stock_bajo' => 3,              // productos con estas unidades o menos se marcan en rojo
];
