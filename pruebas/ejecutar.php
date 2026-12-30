<?php
/**
 * Pruebas P01-P08 por HTTP contra MySQL. Genera pruebas/resultados.md (no toca evidencias.md).
 *
 * Requisitos: haber ejecutado sql/00_usuarios.sql y composer install.
 * Uso:  MYSQL="mysql -uroot -pTU_CLAVE" php pruebas/ejecutar.php
 * Solo usa la base sensores_pruebas.
 */
$raiz = dirname(__DIR__);
const BASE = 'sensores_pruebas';
$mysql = getenv('MYSQL') ?: 'mysql -uroot';
$puerto = (int) (getenv('PUERTO') ?: 8765);
$url = "http://127.0.0.1:$puerto";

/* ---------- Servidor de prueba ---------- */
$config = require "$raiz/config/ejemplo.php";
$config['dsn'] = 'mysql:host=localhost;dbname=' . BASE . ';charset=utf8mb4';
$config['reloj'] = '2026-12-29 09:00:00';
$archivo = tempnam(sys_get_temp_dir(), 'cfg') . '.php';
file_put_contents($archivo, '<?php return ' . var_export($config, true) . ';');

$servidor = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$puerto", '-t', "$raiz/public", "$raiz/public/index.php"],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
    $tubos,
    $raiz,
    getenv() + ['APP_CONFIG' => $archivo, 'PHP_CLI_SERVER_WORKERS' => '4'],
);
register_shutdown_function(function () use ($servidor, $archivo) {
    proc_terminate($servidor);
    @unlink($archivo);
});
usleep(700000);

/* ---------- Utilidades ---------- */
function restaurar(string $escenario): void
{
    global $raiz, $mysql;
    exec('MYSQL=' . escapeshellarg($mysql) . " bash $raiz/sql/restaurar.sh $escenario " . BASE . ' 2>&1', $salida, $codigo);
    $codigo === 0 || exit("No se pudo restaurar:\n" . implode("\n", $salida) . "\n");
}

function admin(string $sql): void
{
    global $mysql;
    exec("$mysql " . BASE . ' -e ' . escapeshellarg($sql) . ' 2>&1', $salida, $codigo);
    $codigo === 0 || exit(implode("\n", $salida) . "\n");
}

function sql(string $consulta): string
{
    global $config;
    $l = $config['lector'];
    $db = new mysqli($l['host'], $l['usuario'], $l['password'], BASE);
    $db->set_charset('utf8mb4');
    $filas = array_map(fn ($f) => implode(' ', $f), $db->query($consulta)->fetch_all());

    return implode('; ', $filas);
}

function peticion(array &$cliente, string $ruta, ?array $post = null): CurlHandle
{
    global $url;
    $c = curl_init($url . $ruta);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIE => $cliente['cookie'] ?? '',
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($post !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post + ['csrf' => $cliente['csrf'] ?? '']));
    }

    return $c;
}

function leer(array &$cliente, CurlHandle $c, string $crudo): array
{
    $corte = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    $cabeceras = substr($crudo, 0, $corte);
    $cuerpo = substr($crudo, $corte);
    if (preg_match('/^Set-Cookie: (PHPSESSID=[^;]+)/mi', $cabeceras, $m)) {
        $cliente['cookie'] = $m[1];
    }
    if (preg_match('/name="csrf" value="([a-f0-9]+)"/', $cuerpo, $m)) {
        $cliente['csrf'] = $m[1];
    }
    preg_match('/^Location: (\S+)/mi', $cabeceras, $l);

    return ['codigo' => curl_getinfo($c, CURLINFO_RESPONSE_CODE), 'cuerpo' => $cuerpo, 'destino' => $l[1] ?? ''];
}

function http(array &$cliente, string $ruta, ?array $post = null): array
{
    $c = peticion($cliente, $ruta, $post);

    return leer($cliente, $c, (string) curl_exec($c));
}

function entrar(string $usuario): array
{
    $cliente = [];
    http($cliente, '/login');
    http($cliente, '/login', ['usuario' => $usuario, 'password' => 'Taller2026'])['codigo'] === 303 || exit("Login falló: $usuario\n");
    http($cliente, '/'); // toma el token CSRF de la sesión nueva

    return $cliente;
}

function confirmacion(string $clave, int $informe = 10, int $version = 1, string $observacion = ''): array
{
    return ['informe_id' => $informe, 'version' => $version, 'clave' => $clave, 'observacion' => $observacion];
}

/** Envío de una ronda. $lecturas: [código => humedad] o lista de pares para repetir códigos. */
function envio(string $clave, array $lecturas, array $extra = []): array
{
    $pares = array_is_list($lecturas) ? $lecturas : array_map(null, array_keys($lecturas), array_values($lecturas));

    return $extra + [
        'informe_id' => 0, 'version' => 0, 'sala_id' => 1, 'fecha' => '2026-12-29', 'ronda' => 2, 'clave' => $clave,
        'codigo' => array_column($pares, 0), 'humedad' => array_column($pares, 1),
    ];
}

function clave(string $letra): string
{
    return str_repeat($letra, 32);
}

const SQL_ESTADO = "SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10";
const SQL_RESULTADO = "SELECT CONCAT(mediana, ' alerta=', alerta, ' activos=', sensores_activos) FROM resultados WHERE informe_id=10";
const SQL_DETALLE = "SELECT CONCAT(codigo, ':', humedad, IF(incluido, '', ' (inactivo)')) FROM detalle_informe WHERE informe_id=10 ORDER BY codigo";
const SQL_CONTEO = "SELECT CONCAT('resultados=', (SELECT COUNT(*) FROM resultados), ' detalle=', (SELECT COUNT(*) FROM detalle_informe), ' claves=', (SELECT COUNT(*) FROM confirmaciones))";
/* Mediana calculada directamente en MySQL, sin pasar por PHP. */
const SQL_MEDIANA = "SELECT CAST(AVG(humedad) AS DECIMAL(4,1)) FROM (SELECT l.humedad, ROW_NUMBER() OVER (ORDER BY l.humedad) AS n, COUNT(*) OVER () AS t FROM informe_lecturas l JOIN sensores s ON s.id = l.sensor_id WHERE l.informe_id = 10 AND l.version = 1 AND s.activo = 1) x WHERE n IN (FLOOR((t + 1) / 2), FLOOR(t / 2) + 1)";
const RANGO = '/resumen?desde=2026-12-29&hasta=2026-12-29';
const RANGO_CSV = '/resumen.csv?desde=2026-12-29&hasta=2026-12-29';
const SIN_CAMBIOS = 'resultados=1 detalle=3 claves=0';

$casos = [];
$actual = null;
function caso(string $id, string $titulo, string $cuenta, string $datos, string $pasos): void
{
    global $casos, $actual;
    $casos[$id] = compact('titulo', 'cuenta', 'datos', 'pasos') + ['filas' => [], 'consultas' => []];
    $actual = $id;
}
function esperar(string $que, mixed $esperado, mixed $real): void
{
    global $casos, $actual;
    $casos[$actual]['filas'][] = [$que, (string) $esperado, (string) $real, (string) $esperado === (string) $real];
}
function esperarSql(string $que, string $esperado, string $consulta): void
{
    global $casos, $actual;
    $casos[$actual]['consultas'][] = $consulta;
    esperar($que, $esperado, sql($consulta));
}

/* ---------- P01 ---------- */
restaurar('base');
caso('P01', 'Valores centrales 60 y 61', 'sup_centro', 'S1..S4 = 80, 42, 61, 60; S5 inactivo (10)', 'Iniciar sesión, abrir /informe?id=10 y pulsar "Emitir informe".');
$sup = entrar('sup_centro');
$r = http($sup, '/informe/confirmar', confirmacion(clave('a')));
esperar('HTTP', 303, $r['codigo']);
esperarSql('Mediana desde las lecturas (MySQL)', '60.5', SQL_MEDIANA);
esperarSql('Mediana guardada y alerta', '60.5 alerta=1 activos=4', SQL_RESULTADO);
esperarSql('Detalle conservado', 'S1:80; S2:42; S3:61; S4:60; S5:10 (inactivo)', SQL_DETALLE);
esperarSql('Expediente', 'informe=confirmado v2', SQL_ESTADO);
$aud = entrar('aud_centro');
$resumenP01 = http($aud, RANGO)['cuerpo'];
$csvP01 = http($aud, RANGO_CSV)['cuerpo'];
esperar('Totales en CSV', 'TOTAL,1,1,0,,', trim((string) strrchr(trim($csvP01), "\n")));
esperar('Mismos totales en pantalla', 1, preg_match('~TOTAL</th><th>1</th><th>1</th><th>0</th>~', $resumenP01));

/* ---------- P07 (continúa P01) ---------- */
caso('P07', 'Reintento con la misma clave', 'sup_centro', 'Continuación de P01', 'Repetir el mismo POST; luego repetirlo cambiando la observación con la misma clave.');
$antes = sql(SQL_CONTEO);
$r2 = http($sup, '/informe/confirmar', confirmacion(clave('a')));
esperar('Reintento: HTTP', 303, $r2['codigo']);
esperar('Reintento: mismo comprobante', $r['destino'], $r2['destino']);
$r3 = http($sup, '/informe/confirmar', confirmacion(clave('a'), 10, 1, 'contenido cambiado'));
esperar('Clave con otros datos: HTTP', 409, $r3['codigo']);
esperarSql('Sin otro movimiento', $antes, SQL_CONTEO);

/* ---------- P05 (continúa P01) ---------- */
caso('P05', 'Acceso desde la otra sede', 'sup_sur y aud_sur', 'Expediente 10 de Centro', 'Abrir el detalle, hacer POST directo con su propio token CSRF y pedir el CSV.');
$sur = entrar('sup_sur');
$audSur = entrar('aud_sur');
$antes = sql(SQL_CONTEO);
esperar('GET /informe?id=10', 403, http($sur, '/informe?id=10')['codigo']);
esperar('POST directo de confirmar', 403, http($sur, '/informe/confirmar', confirmacion(clave('b')))['codigo']);
esperar('POST directo de devolver', 403, http($sur, '/informe/devolver', confirmacion(clave('b')) + ['motivo' => 'x'])['codigo']);
esperar('Comprobante de Centro', 403, http($sur, '/resultado?clave=' . clave('a'))['codigo']);
esperar('CSV pidiendo sede=1', 403, http($audSur, RANGO_CSV . '&sede=1')['codigo']);
$csvSur = http($audSur, RANGO_CSV)['cuerpo'];
esperar('CSV de Sur sin datos de Centro', 0, preg_match('/Sala A/', $csvSur));
esperar('CSV de Sur con sus propios datos', 1, preg_match('/Depósito Sur/u', $csvSur));
esperar('Pantalla de Sur sin datos de Centro', 0, preg_match('/Sala A/', http($audSur, RANGO)['cuerpo']));
esperarSql('Sin cambios', $antes, SQL_CONTEO);

/* ---------- P02, P03, P04 ---------- */
foreach ([
    ['P02', 'sin_s1', 'S1 inactivo', 'S1 desactivado: 42, 60, 61', '60.0 alerta=0 activos=3'],
    ['P04', 's3_60', 'S3 cambia a 60', 'Activos: 80, 42, 60, 60', '60.0 alerta=0 activos=4'],
] as [$id, $escenario, $titulo, $datos, $esperado]) {
    restaurar($escenario);
    caso($id, $titulo, 'sup_centro', $datos, 'Emitir el informe 10.');
    $sup = entrar('sup_centro');
    esperar('HTTP', 303, http($sup, '/informe/confirmar', confirmacion(clave('a')))['codigo']);
    esperarSql('Mediana 60 sin alerta', $esperado, SQL_RESULTADO);
    esperarSql('Expediente', 'informe=confirmado v2', SQL_ESTADO);
}

restaurar('sin_s1_s2');
caso('P03', 'Falta de lecturas activas', 'sup_centro', 'S1 y S2 desactivados: quedan 2 activos', 'Emitir el informe 10.');
$sup = entrar('sup_centro');
esperar('HTTP', 409, http($sup, '/informe/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Expediente sin cambios', 'informe=en_revision v1', SQL_ESTADO);
esperarSql('Sin resultado, detalle ni clave', SIN_CAMBIOS, SQL_CONTEO);

/* ---------- P06 ---------- */
restaurar('base');
caso('P06', 'Falla parcial y rollback', 'sup_centro', 'Disparador que falla al insertar el detalle (después de guardar el resultado)', 'Crear el disparador, emitir, revisar la base, borrar el disparador y reenviar la misma clave.');
admin("CREATE TRIGGER falla_prueba BEFORE INSERT ON detalle_informe FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fallo forzado'");
$sup = entrar('sup_centro');
esperar('HTTP con fallo', 500, http($sup, '/informe/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Sin resultado, detalle ni clave', SIN_CAMBIOS, SQL_CONTEO);
esperarSql('Expediente sin cambios', 'informe=en_revision v1', SQL_ESTADO);
admin('DROP TRIGGER falla_prueba');
esperar('Reenvío sin fallo: HTTP', 303, http($sup, '/informe/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Ahora sí se guarda', 'resultados=2 detalle=8 claves=1', SQL_CONTEO);

/* ---------- P08 ---------- */
restaurar('base');
caso('P08', 'Concurrencia sobre la versión 1', 'sup_centro y sup_centro2', 'Claves distintas, peticiones simultáneas', 'Una conexión aparte bloquea la fila de la sala, se lanzan ambos POST, se comprueba que esperan y se libera.');
$uno = entrar('sup_centro');
$dos = entrar('sup_centro2');
$candado = new mysqli('localhost', $config['usuario'], $config['password'], BASE);
$candado->begin_transaction();
$candado->query('SELECT id FROM salas WHERE id = 1 FOR UPDATE')->fetch_all();
$multi = curl_multi_init();
$c1 = peticion($uno, '/informe/confirmar', confirmacion(clave('c')));
$c2 = peticion($dos, '/informe/confirmar', confirmacion(clave('d')));
curl_multi_add_handle($multi, $c1);
curl_multi_add_handle($multi, $c2);
$inicio = microtime(true);
do {
    curl_multi_exec($multi, $activos);
    curl_multi_select($multi, 0.1);
} while (microtime(true) - $inicio < 1.5);
esperar('Peticiones esperando el bloqueo', 2, $activos);
$candado->commit();
do {
    curl_multi_exec($multi, $activos);
    curl_multi_select($multi, 0.1);
} while ($activos);
$codigos = [curl_getinfo($c1, CURLINFO_RESPONSE_CODE), curl_getinfo($c2, CURLINFO_RESPONSE_CODE)];
sort($codigos);
esperar('Códigos de ambas sesiones', '303 409', implode(' ', $codigos));
esperarSql('Solo avanza a versión 2', 'informe=confirmado v2', SQL_ESTADO);
esperarSql('Un solo resultado nuevo', 'resultados=2 detalle=8 claves=1', SQL_CONTEO);
$aud = entrar('aud_centro');
esperar('CSV igual que en P01', $csvP01, http($aud, RANGO_CSV)['cuerpo']);
$tabla = fn (string $h) => preg_match('~<table>.*</table>~s', $h, $m) ? $m[0] : '';
esperar('Resumen igual que en P01', $tabla($resumenP01), $tabla(http($aud, RANGO)['cuerpo']));

/* ---------- Variación ---------- */
restaurar('variacion_39_5');
caso('VAR', 'Variación individual: mediana 39,5', 'sup_centro', 'Activos 39, 40, 35, 70. Predicción: (39+40)/2 = 39,5, con alerta. Redondeando primero sería 40, sin alerta', 'Emitir el informe 10.');
$sup = entrar('sup_centro');
esperar('HTTP', 303, http($sup, '/informe/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Mediana desde las lecturas (MySQL)', '39.5', SQL_MEDIANA);
esperarSql('Guardada con medio punto y alerta', '39.5 alerta=1 activos=4', SQL_RESULTADO);
esperarSql('Si se redondeara antes: 40, sin alerta', '40 0', 'SELECT ROUND(mediana), ROUND(mediana) NOT BETWEEN 40 AND 60 FROM resultados WHERE informe_id=10');

/* ---------- Controles adicionales ---------- */
restaurar('base');
caso('X01', 'El supervisor no confirma una solicitud propia', 'sup_centro', 'Expediente 10 cuyo autor es sup_centro (antes era operador)', 'Intentar emitir el informe.');
admin('UPDATE informes SET autor_id = 2 WHERE id = 10');
$sup = entrar('sup_centro');
esperar('HTTP', 403, http($sup, '/informe/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Sin cambios', SIN_CAMBIOS, SQL_CONTEO);

restaurar('base');
caso('X02', 'Devolver, reenviar y pestaña antigua', 'sup_centro y op_centro', 'Expediente 10 versión 1', 'Devolver sin motivo, devolver con motivo, reenviar dos veces con la misma clave y confirmar desde la pestaña antigua.');
$sup = entrar('sup_centro');
$op = entrar('op_centro');
esperar('Devolver sin motivo', 422, http($sup, '/informe/devolver', ['informe_id' => 10, 'version' => 1, 'clave' => clave('1'), 'motivo' => ' '])['codigo']);
esperar('Devolver con motivo', 303, http($sup, '/informe/devolver', ['informe_id' => 10, 'version' => 1, 'clave' => clave('2'), 'motivo' => 'Revisar S1'])['codigo']);
$nuevo = envio(clave('3'), ['S1' => 58, 'S2' => 42, 'S3' => 61, 'S4' => 60, 'S5' => 10], ['informe_id' => 10, 'version' => 1]);
esperar('Reenvío', 303, http($op, '/informe/enviar', $nuevo)['codigo']);
esperar('Reintento del reenvío', 303, http($op, '/informe/enviar', $nuevo)['codigo']);
esperar('Misma clave con otra lectura', 409, http($op, '/informe/enviar', ['humedad' => [59, 42, 61, 60, 10]] + $nuevo)['codigo']);
esperar('Envío nuevo sobre versión antigua', 409, http($op, '/informe/enviar', ['clave' => clave('4')] + $nuevo)['codigo']);
esperar('Confirmar desde pestaña antigua', 409, http($sup, '/informe/confirmar', confirmacion(clave('5'), 10, 1))['codigo']);
esperarSql('Se conservan las lecturas originales', '1 80; 2 58', 'SELECT version, humedad FROM informe_lecturas WHERE informe_id=10 AND sensor_id=1 ORDER BY version');
esperarSql('Expediente', 'informe=en_revision v2', SQL_ESTADO);

restaurar('base');
caso('X03', 'Validación de datos y seguridad básica', 'op_centro', 'Límites de humedad, códigos, sensores activos, CSRF y método', 'Enviar solicitudes nuevas variando las lecturas.');
$op = entrar('op_centro');
$bien = ['S1' => 0, 'S2' => 100, 'S3' => 50, 'S4' => 50, 'S5' => 10];
foreach ([['101', 101, 422], ['-1', -1, 422], ['decimal 50.5', '50.5', 422]] as $i => [$nombre, $valor, $codigo]) {
    esperar("Humedad $nombre", $codigo, http($op, '/informe/enviar', envio(clave((string) $i), ['S1' => $valor] + $bien))['codigo']);
}
esperar('Código repetido', 409, http($op, '/informe/enviar', envio(clave('6'), [['S1', 50], ['S1', 51], ['S3', 50], ['S4', 50], ['S5', 1]]))['codigo']);
esperar('Sensor desconocido', 422, http($op, '/informe/enviar', envio(clave('7'), ['Z9' => 50] + $bien))['codigo']);
esperar('Falta un sensor', 422, http($op, '/informe/enviar', envio(clave('8'), ['S1' => 50, 'S2' => 50, 'S3' => 50]))['codigo']);
esperar('Extremos 0 y 100', 303, http($op, '/informe/enviar', envio(clave('9'), $bien))['codigo']);
esperar('Misma sala, fecha y ronda', 409, http($op, '/informe/enviar', envio(clave('a'), $bien))['codigo']);
esperar('Sala de otra sede', 403, http($op, '/informe/enviar', envio(clave('b'), $bien, ['sala_id' => 3]))['codigo']);
admin('UPDATE sensores SET activo = 0 WHERE id IN (1, 2)');
esperar('Menos de tres activos al enviar', 409, http($op, '/informe/enviar', envio(clave('c'), $bien, ['ronda' => 3]))['codigo']);
esperar('POST sin token CSRF', 403, http($op, '/informe/enviar', ['csrf' => 'falso'] + envio(clave('d'), $bien))['codigo']);
esperar('GET sobre una ruta de modificación', 405, http($op, '/informe/enviar')['codigo']);
esperarSql('Solo se creó un expediente nuevo', '3', 'SELECT COUNT(*) FROM informes');

/* ---------- Informe ---------- */
$commit = getenv('COMMIT') ?: trim((string) shell_exec('git -C ' . escapeshellarg($raiz) . ' rev-parse --short HEAD 2>/dev/null'));
$md = "# Evidencias de pruebas\n\n**Estudiante:** Yucra Andre\n\nGenerado por `pruebas/ejecutar.php` el " . date('Y-m-d H:i') . " UTC · commit del código probado: `$commit` · MySQL " . sql('SELECT VERSION()') . " · PHP " . PHP_VERSION . ".\n\nReloj fijado en `2026-12-29 09:00`. Contraseña de las cuentas de prueba: `Taller2026`.\n";
$fallos = 0;
ksort($casos);
foreach ($casos as $id => $c) {
    $md .= "\n## $id · {$c['titulo']}\n\n- **Cuenta:** {$c['cuenta']}\n- **Datos:** {$c['datos']}\n- **Pasos:** {$c['pasos']}\n- **Commit:** `$commit`\n\n| Comprobación | Esperado | Real | OK |\n|---|---|---|---|\n";
    foreach ($c['filas'] as [$que, $esp, $real, $ok]) {
        $corto = fn (string $s) => mb_strlen($s) > 60 ? '(contenido idéntico, ' . strlen($s) . ' bytes)' : str_replace(["|", "\n"], ['\|', ' '], $s);
        $md .= "| $que | {$corto($esp)} | {$corto($real)} | " . ($ok ? '✅' : '❌') . " |\n";
        $fallos += $ok ? 0 : 1;
        echo ($ok ? 'OK   ' : 'FALLA') . " $id $que" . ($ok ? '' : " (esperado: $esp, real: $real)") . "\n";
    }
    if ($c['consultas']) {
        $md .= "\n```sql\n" . implode(";\n", array_unique($c['consultas'])) . ";\n```\n";
    }
}
file_put_contents("$raiz/pruebas/resultados.md", $md);
echo $fallos ? "\n$fallos comprobaciones fallaron.\n" : "\nTodas las comprobaciones pasaron.\n";
exit($fallos ? 1 : 0);
