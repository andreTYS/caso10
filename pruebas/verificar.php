<?php
/**
 * Consulta de verificación con MySQLi, de solo lectura.
 * Uso: php pruebas/verificar.php [id_informe] [base]
 */
$raiz = dirname(__DIR__);
$config = require is_file("$raiz/config/config.php") ? "$raiz/config/config.php" : "$raiz/config/ejemplo.php";
$l = $config['lector'];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($l['host'], $l['usuario'], $l['password'], $argv[2] ?? $l['base']);
$db->set_charset('utf8mb4');
$db->query('SET SESSION TRANSACTION READ ONLY');
$id = (int) ($argv[1] ?? 10);

$consultas = [
    'Informe' => 'SELECT id, estado, version, fecha, ronda FROM informes WHERE id = ?',
    'Lecturas activas en orden ascendente' => 'SELECT s.codigo, l.humedad FROM informe_lecturas l JOIN sensores s ON s.id = l.sensor_id WHERE l.informe_id = ? AND s.activo = 1 ORDER BY l.humedad',
    'Resultado' => 'SELECT mediana, alerta, sensores_activos, cuenta_id, fecha FROM resultados WHERE informe_id = ?',
    'Detalle guardado' => 'SELECT codigo, humedad, incluido FROM detalle_informe WHERE informe_id = ? ORDER BY codigo',
    'Confirmaciones' => 'SELECT accion, version, cuenta_id, clave FROM confirmaciones WHERE informe_id = ? ORDER BY id',
];
foreach ($consultas as $titulo => $sql) {
    $st = $db->prepare($sql);
    $st->bind_param('i', $id);
    $st->execute();
    echo "== $titulo ==\n";
    foreach ($st->get_result() as $fila) {
        echo '  ' . implode(' | ', $fila) . "\n";
    }
}
