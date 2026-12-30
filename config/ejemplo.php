<?php
// Copia este archivo a config/config.php y ajusta los datos de conexión.
return [
    'dsn'      => 'mysql:host=localhost;dbname=sensores;charset=utf8mb4',
    'usuario'  => 'app_sens',
    'password' => 'app_sens_demo',

    // Cuenta de solo lectura para pruebas/verificar.php (MySQLi).
    'lector'   => ['host' => 'localhost', 'usuario' => 'lector_sens', 'password' => 'lector_demo', 'base' => 'sensores'],

    'zona'     => 'America/Lima',
    // Reloj fijo para las pruebas, por ejemplo '2026-12-29 09:00:00'. null = hora real.
    'reloj'    => null,
];
