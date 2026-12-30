<?php
namespace App;

use App\Dominio\Cuenta;
use App\Dominio\Informe;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class RepositorioPDO implements Repositorio
{
    public function __construct(private PDO $conexion)
    {
    }

    public static function conectar(array $config): PDO
    {
        return new PDO($config['dsn'], $config['usuario'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private function consulta(string $sql, array $parametros = []): PDOStatement
    {
        $st = $this->conexion->prepare($sql);
        $st->execute($parametros);

        return $st;
    }

    private function fila(string $sql, array $parametros = []): ?array
    {
        return $this->consulta($sql, $parametros)->fetch() ?: null;
    }

    private function filas(string $sql, array $parametros = []): array
    {
        return $this->consulta($sql, $parametros)->fetchAll();
    }

    /**
     * Una transacción por operación. Se repite una sola vez ante un interbloqueo
     * o si otra conexión registró primero la misma clave.
     */
    public function transaccion(callable $operacion): mixed
    {
        for ($intento = 1; ; $intento++) {
            $this->conexion->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $this->conexion->beginTransaction();
            try {
                $resultado = $operacion();
                $this->conexion->commit();

                return $resultado;
            } catch (Throwable $e) {
                if ($this->conexion->inTransaction()) {
                    $this->conexion->rollBack();
                }
                $codigo = $e instanceof PDOException ? ($e->errorInfo[1] ?? 0) : 0;
                if ($intento === 1 && ($codigo === 1062 || $codigo === 1213)) {
                    continue;
                }
                throw $e;
            }
        }
    }

    public function cuenta(int $id): ?Cuenta
    {
        $f = $this->fila('SELECT id, nombre, rol, sede_id FROM cuentas WHERE id = ?', [$id]);

        return $f ? Cuenta::desdeFila($f) : null;
    }

    public function cuentaPorUsuario(string $usuario): ?array
    {
        return $this->fila('SELECT id, clave_hash FROM cuentas WHERE usuario = ?', [$usuario]);
    }

    public function informe(int $id): ?Informe
    {
        $f = $this->fila('SELECT * FROM informes WHERE id = ?', [$id]);

        return $f ? Informe::desdeFila($f) : null;
    }

    public function sala(int $id): ?array
    {
        return $this->fila('SELECT * FROM salas WHERE id = ?', [$id]);
    }

    public function sensoresDeSala(int $salaId): array
    {
        return $this->filas('SELECT id, codigo, activo FROM sensores WHERE sala_id = ? ORDER BY codigo', [$salaId]);
    }

    public function bloquearSala(int $salaId): void
    {
        // Fila compartida: serializa todas las operaciones sobre la misma sala.
        $this->fila('SELECT id FROM salas WHERE id = ? FOR UPDATE', [$salaId]);
    }

    public function bloquear(int $informeId): ?Informe
    {
        $f = $this->fila('SELECT * FROM informes WHERE id = ? FOR UPDATE', [$informeId]);

        return $f ? Informe::desdeFila($f) : null;
    }

    public function bloquearLecturas(int $informeId, int $version): array
    {
        // Bloquea lecturas y sensores: nadie puede desactivar un sensor a mitad del cálculo.
        $filas = $this->filas(
            'SELECT l.id, l.sensor_id, s.codigo, l.humedad, s.activo
               FROM informe_lecturas l JOIN sensores s ON s.id = l.sensor_id
              WHERE l.informe_id = ? AND l.version = ?
              ORDER BY s.codigo FOR UPDATE',
            [$informeId, $version],
        );

        return array_map(fn (array $f) => [
            'origen_id' => (int) $f['id'],
            'sensor_id' => (int) $f['sensor_id'],
            'codigo' => $f['codigo'],
            'humedad' => (int) $f['humedad'],
            'activo' => (bool) $f['activo'],
        ], $filas);
    }

    public function buscarClave(string $clave): ?array
    {
        return $this->fila('SELECT * FROM confirmaciones WHERE clave = ?', [$clave]);
    }

    public function existeRonda(int $salaId, string $fecha, int $ronda): bool
    {
        return (bool) $this->fila('SELECT id FROM informes WHERE sala_id = ? AND fecha = ? AND ronda = ?', [$salaId, $fecha, $ronda]);
    }

    public function crearInforme(int $salaId, int $sedeId, int $autorId, string $fecha, int $ronda, string $ahora): int
    {
        $this->consulta(
            "INSERT INTO informes (sala_id, sede_id, autor_id, fecha, ronda, version, estado, creado_en)
             VALUES (?, ?, ?, ?, ?, 1, 'en_revision', ?)",
            [$salaId, $sedeId, $autorId, $fecha, $ronda, $ahora],
        );

        return (int) $this->conexion->lastInsertId();
    }

    public function nuevaVersion(int $informeId, int $version): void
    {
        $this->consulta("UPDATE informes SET version = ?, estado = 'en_revision' WHERE id = ?", [$version, $informeId]);
    }

    public function guardarLecturas(int $informeId, int $version, array $lecturas): void
    {
        foreach ($lecturas as $sensorId => $humedad) {
            $this->consulta(
                'INSERT INTO informe_lecturas (informe_id, version, sensor_id, humedad) VALUES (?, ?, ?, ?)',
                [$informeId, $version, $sensorId, $humedad],
            );
        }
    }

    public function guardar(array $r): int
    {
        $this->consulta(
            'INSERT INTO resultados (informe_id, sala_id, sede_id, mediana, alerta, sensores_activos, observacion, cuenta_id, fecha)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$r['informeId'], $r['salaId'], $r['sedeId'], $r['mediana'], (int) $r['alerta'], $r['activos'], $r['observacion'], $r['cuentaId'], $r['fecha']],
        );
        $resultado = (int) $this->conexion->lastInsertId();
        foreach ($r['detalle'] as $d) {
            $this->consulta(
                'INSERT INTO detalle_informe (informe_id, sensor_id, codigo, humedad, incluido, origen_id) VALUES (?, ?, ?, ?, ?, ?)',
                [$r['informeId'], $d['sensor_id'], $d['codigo'], $d['humedad'], (int) $d['activo'], $d['origen_id']],
            );
        }
        $this->consulta("UPDATE informes SET estado = 'confirmado', version = ? WHERE id = ?", [$r['version'], $r['informeId']]);

        return $resultado;
    }

    public function marcarDevuelto(int $informeId): void
    {
        $this->consulta("UPDATE informes SET estado = 'devuelto' WHERE id = ?", [$informeId]);
    }

    public function registrarHistorial(int $informeId, int $version, int $cuentaId, string $accion, string $motivo, string $fecha): int
    {
        $this->consulta(
            'INSERT INTO historial (informe_id, version, cuenta_id, accion, motivo, fecha) VALUES (?, ?, ?, ?, ?, ?)',
            [$informeId, $version, $cuentaId, $accion, $motivo, $fecha],
        );

        return (int) $this->conexion->lastInsertId();
    }

    public function registrarConfirmacion(string $clave, string $huella, int $cuentaId, string $accion, int $informeId, int $version, int $resultadoId, string $fecha): void
    {
        $this->consulta(
            'INSERT INTO confirmaciones (clave, huella, cuenta_id, accion, informe_id, version, resultado_id, fecha)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$clave, $huella, $cuentaId, $accion, $informeId, $version, $resultadoId, $fecha],
        );
    }

    /* ---------- Consultas de pantalla: siempre filtradas por sede ---------- */

    public function sede(int $id): string
    {
        return (string) $this->consulta('SELECT nombre FROM sedes WHERE id = ?', [$id])->fetchColumn();
    }

    public function listarInformes(int $sedeId): array
    {
        return $this->filas(
            'SELECT i.*, s.nombre AS sala, c.nombre AS autor, r.mediana, r.alerta
               FROM informes i
               JOIN salas s ON s.id = i.sala_id
               JOIN cuentas c ON c.id = i.autor_id
               LEFT JOIN resultados r ON r.informe_id = i.id
              WHERE i.sede_id = ? ORDER BY i.fecha DESC, s.nombre, i.ronda',
            [$sedeId],
        );
    }

    public function salasDeSede(int $sedeId): array
    {
        return $this->filas('SELECT * FROM salas WHERE sede_id = ? ORDER BY nombre', [$sedeId]);
    }

    /** Datos de origen, versiones, resultado e historial de un expediente ya autorizado. */
    public function expediente(int $informeId): array
    {
        $cabecera = $this->fila(
            'SELECT i.*, s.nombre AS sala, d.nombre AS sede, c.nombre AS autor
               FROM informes i
               JOIN salas s ON s.id = i.sala_id
               JOIN sedes d ON d.id = i.sede_id
               JOIN cuentas c ON c.id = i.autor_id
              WHERE i.id = ?',
            [$informeId],
        );
        $versiones = [];
        foreach ($this->filas(
            'SELECT l.version, s.codigo, l.humedad, s.activo, l.sensor_id
               FROM informe_lecturas l JOIN sensores s ON s.id = l.sensor_id
              WHERE l.informe_id = ? ORDER BY l.version DESC, s.codigo',
            [$informeId],
        ) as $f) {
            $versiones[(int) $f['version']][] = $f;
        }

        return [
            'cabecera' => $cabecera,
            'versiones' => $versiones,
            'resultado' => $this->fila(
                'SELECT r.*, c.nombre AS cuenta FROM resultados r JOIN cuentas c ON c.id = r.cuenta_id WHERE r.informe_id = ?',
                [$informeId],
            ),
            'detalle' => $this->filas('SELECT * FROM detalle_informe WHERE informe_id = ? ORDER BY codigo', [$informeId]),
            'historial' => $this->filas(
                'SELECT h.*, c.nombre AS cuenta FROM historial h JOIN cuentas c ON c.id = h.cuenta_id
                  WHERE h.informe_id = ? ORDER BY h.id',
                [$informeId],
            ),
        ];
    }

    public function resumen(int $sedeId, string $desde, string $hasta): array
    {
        $st = $this->consulta('CALL sp_resumen(?, ?, ?)', [$sedeId, $desde, $hasta]);
        $filas = $st->fetchAll();
        $st->closeCursor();

        return $filas;
    }
}
