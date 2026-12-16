<?php
// Configuración de la conexión a MySQL (WAMP).
// En WAMP el usuario por defecto es "root" sin contraseña y MySQL usa el puerto 3306.
// Si usas MariaDB de WAMP, cambia el puerto a 3307.
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'ferremundo',
    'db_user' => 'root',
    'db_pass' => '',
    // Unidades a partir de las cuales (o menos) un producto se marca como "stock bajo"
    'stock_bajo' => 5,
    // Zona horaria para la fecha del encabezado
    'zona_horaria' => 'America/Bogota',
];
