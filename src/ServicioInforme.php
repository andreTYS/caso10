<?php
namespace App;

use App\Dominio\Cuenta;
use App\Dominio\Estado;
use App\Dominio\Informe;
use App\Dominio\Mediana;
use App\Dominio\Rol;
use App\Excepciones\Conflicto;
use App\Excepciones\Invalido;
use App\Excepciones\NoEncontrado;
use App\Excepciones\Prohibido;
use DateTimeImmutable;

final class ServicioInforme
{
    public const MINIMO_ACTIVOS = 3;

    public function __construct(private Repositorio $repo, private Reloj $reloj)
    {
    }

    /** La sede de la cuenta se contrasta con la sede real del expediente guardada en MySQL. */
    public function validarAlcance(Cuenta $cuenta, ?Informe $informe, Rol ...$roles): Informe
    {
        if ($informe === null) {
            throw new NoEncontrado('El expediente no existe.');
        }
        if ($informe->sedeId !== $cuenta->sedeId || ($roles && !in_array($cuenta->rol, $roles, true))) {
            throw new Prohibido('No tienes permiso sobre este expediente.');
        }

        return $informe;
    }

    private function validarDecisor(Cuenta $cuenta, ?Informe $informe): Informe
    {
        $informe = $this->validarAlcance($cuenta, $informe, Rol::Supervisor);
        if ($informe->autorId === $cuenta->id) {
            throw new Prohibido('No puedes decidir sobre una solicitud propia.');
        }

        return $informe;
    }

    private function validarAutor(Cuenta $cuenta, ?Informe $informe): Informe
    {
        $informe = $this->validarAlcance($cuenta, $informe, Rol::Operador);
        if ($informe->autorId !== $cuenta->id) {
            throw new Prohibido('Solo el autor puede corregir la solicitud.');
        }

        return $informe;
    }

    private function validarSala(Cuenta $cuenta, int $salaId): void
    {
        $sala = $this->repo->sala($salaId);
        if ($sala === null || (int) $sala['sede_id'] !== $cuenta->sedeId) {
            throw new Prohibido('La sala no pertenece a tu sede.');
        }
    }

    /**
     * RF02. Crea una solicitud ($informeId = 0) o reenvía una devuelta.
     * @return string clave del comprobante
     */
    public function enviar(Cuenta $cuenta, int $informeId, int $version, string $clave, array $entrada): string
    {
        $this->validarClave($clave);
        if ($cuenta->rol !== Rol::Operador) {
            throw new Prohibido('Solo el operador prepara solicitudes.');
        }

        if ($informeId > 0) {
            $salaId = $this->validarAutor($cuenta, $this->repo->informe($informeId))->salaId;
            $fecha = '';
            $ronda = 0;
        } else {
            $salaId = (int) $this->texto($entrada, 'sala_id');
            $this->validarSala($cuenta, $salaId);
            [$fecha, $ronda] = $this->validarRonda($entrada);
        }

        $pares = $this->leerPares($entrada);
        $huella = $this->huella('enviar', $informeId, [$version, $salaId, $fecha, $ronda, $pares]);

        return $this->repo->transaccion(function () use ($cuenta, $informeId, $version, $clave, $salaId, $fecha, $ronda, $pares, $huella) {
            $this->repo->bloquearSala($salaId);
            $cuenta = $this->releerCuenta($cuenta);
            $informe = null;
            if ($informeId > 0) {
                $informe = $this->validarAutor($cuenta, $this->repo->bloquear($informeId));
            } else {
                $this->validarSala($cuenta, $salaId);
            }

            if ($this->esReintento($clave, $huella, $cuenta)) {
                return $clave;
            }

            $lecturas = $this->resolverSensores($salaId, $pares);
            $ahora = $this->reloj->ahora();
            if ($informe === null) {
                if ($this->repo->existeRonda($salaId, $fecha, $ronda)) {
                    throw new Conflicto('Esa sala ya tiene un expediente para la misma fecha y ronda.');
                }
                $nueva = 1;
                $id = $this->repo->crearInforme($salaId, $cuenta->sedeId, $cuenta->id, $fecha, $ronda, $ahora);
            } else {
                if ($informe->version !== $version) {
                    throw new Conflicto('Estás trabajando sobre una versión antigua.');
                }
                if ($informe->estado !== Estado::Devuelto) {
                    throw new Conflicto('Solo se puede reenviar una solicitud devuelta.');
                }
                $nueva = $informe->version + 1;
                $id = $informe->id;
                $this->repo->nuevaVersion($id, $nueva);
            }

            $this->repo->guardarLecturas($id, $nueva, $lecturas);
            $resultado = $this->repo->registrarHistorial($id, $nueva, $cuenta->id, 'enviar', '', $ahora);
            $this->repo->registrarConfirmacion($clave, $huella, $cuenta->id, 'enviar', $id, $nueva, $resultado, $ahora);

            return $clave;
        });
    }

    /** RF03. Emite el informe. @return string clave del comprobante */
    public function confirmar(Cuenta $cuenta, int $informeId, int $version, string $clave, string $observacion): string
    {
        $this->validarClave($clave);
        $salaId = $this->validarDecisor($cuenta, $this->repo->informe($informeId))->salaId;
        $observacion = $this->acotar($observacion, 255, 'observación');
        $huella = $this->huella('confirmar', $informeId, [$version, $observacion]);

        return $this->repo->transaccion(function () use ($cuenta, $informeId, $version, $clave, $salaId, $observacion, $huella) {
            // Orden de bloqueo fijo: sala, informe, lecturas y sensores.
            $this->repo->bloquearSala($salaId);
            $informe = $this->repo->bloquear($informeId);
            $cuenta = $this->releerCuenta($cuenta);
            $informe = $this->validarDecisor($cuenta, $informe);

            if ($this->esReintento($clave, $huella, $cuenta)) {
                return $clave;
            }
            $this->exigirRevision($informe, $version);

            $detalle = $this->repo->bloquearLecturas($informe->id, $informe->version);
            $rama = $this->resolverRama($detalle);
            $fecha = $this->reloj->ahora();
            $nueva = $informe->version + 1;
            $resultado = $this->repo->guardar($rama + [
                'informeId' => $informe->id,
                'salaId' => $informe->salaId,
                'sedeId' => $informe->sedeId,
                'detalle' => $detalle,
                'observacion' => $observacion,
                'cuentaId' => $cuenta->id,
                'version' => $nueva,
                'fecha' => $fecha,
            ]);
            $this->repo->registrarHistorial($informe->id, $nueva, $cuenta->id, 'confirmar', $observacion, $fecha);
            $this->repo->registrarConfirmacion($clave, $huella, $cuenta->id, 'confirmar', $informe->id, $nueva, $resultado, $fecha);

            return $clave;
        });
    }

    /** RF04. Devuelve para corrección. @return string clave del comprobante */
    public function devolver(Cuenta $cuenta, int $informeId, int $version, string $clave, string $motivo): string
    {
        $this->validarClave($clave);
        $salaId = $this->validarDecisor($cuenta, $this->repo->informe($informeId))->salaId;
        $motivo = $this->acotar($motivo, 255, 'motivo');
        if ($motivo === '') {
            throw new Invalido('Indica el motivo de la devolución.');
        }
        $huella = $this->huella('devolver', $informeId, [$version, $motivo]);

        return $this->repo->transaccion(function () use ($cuenta, $informeId, $version, $clave, $salaId, $motivo, $huella) {
            $this->repo->bloquearSala($salaId);
            $informe = $this->repo->bloquear($informeId);
            $cuenta = $this->releerCuenta($cuenta);
            $informe = $this->validarDecisor($cuenta, $informe);

            if ($this->esReintento($clave, $huella, $cuenta)) {
                return $clave;
            }
            $this->exigirRevision($informe, $version);

            $fecha = $this->reloj->ahora();
            $this->repo->marcarDevuelto($informe->id);
            $resultado = $this->repo->registrarHistorial($informe->id, $informe->version, $cuenta->id, 'devolver', $motivo, $fecha);
            $this->repo->registrarConfirmacion($clave, $huella, $cuenta->id, 'devolver', $informe->id, $informe->version, $resultado, $fecha);

            return $clave;
        });
    }

    /**
     * Aplica las reglas con los datos vigentes.
     * Rama A: dentro de rango. Rama B: con alerta.
     * @return array{mediana:string,alerta:bool,activos:int}
     */
    public function resolverRama(array $lecturas): array
    {
        $activos = array_column(array_filter($lecturas, fn (array $l) => $l['activo']), 'humedad');
        $this->exigirActivos(count($activos));
        $mediana = Mediana::de($activos);

        return ['mediana' => $mediana->decimal(), 'alerta' => $mediana->fueraDeRango(), 'activos' => count($activos)];
    }

    private function exigirActivos(int $cantidad): void
    {
        if ($cantidad < self::MINIMO_ACTIVOS) {
            throw new Conflicto("Faltan lecturas activas: hay $cantidad y se necesitan al menos " . self::MINIMO_ACTIVOS . '.');
        }
    }

    /**
     * Convierte los códigos enviados en sensores de la sala.
     * @param list<array{0:string,1:int}> $pares
     * @return array<int,int> sensorId => humedad
     */
    private function resolverSensores(int $salaId, array $pares): array
    {
        $sensores = array_column($this->repo->sensoresDeSala($salaId), null, 'codigo');
        $lecturas = [];
        $activos = 0;
        foreach ($pares as [$codigo, $humedad]) {
            $sensor = $sensores[$codigo] ?? throw new Invalido("El sensor $codigo no existe en la sala.");
            $lecturas[(int) $sensor['id']] = $humedad;
            $activos += (int) $sensor['activo'];
        }
        if (count($lecturas) !== count($sensores)) {
            throw new Invalido('Registra una lectura por cada sensor de la sala.');
        }
        $this->exigirActivos($activos);

        return $lecturas;
    }

    /** @return list<array{0:string,1:int}> */
    private function leerPares(array $entrada): array
    {
        $codigos = $entrada['codigo'] ?? null;
        $valores = $entrada['humedad'] ?? null;
        if (!is_array($codigos) || !is_array($valores) || $codigos === [] || count($codigos) !== count($valores) || count($codigos) > 50) {
            throw new Invalido('Envía las lecturas de la ronda.');
        }
        $pares = [];
        $vistos = [];
        foreach (array_values($codigos) as $i => $codigo) {
            $codigo = is_string($codigo) ? strtoupper(trim($codigo)) : '';
            $valor = array_values($valores)[$i];
            $valor = is_string($valor) ? trim($valor) : '';
            if (!preg_match('/^[A-Z0-9-]{1,20}$/D', $codigo)) {
                throw new Invalido('Código de sensor no válido.');
            }
            if (isset($vistos[$codigo])) {
                throw new Conflicto("El código $codigo está repetido.");
            }
            if (!preg_match('/^(100|[1-9]?[0-9])$/D', $valor)) {
                throw new Invalido("La humedad de $codigo debe ser un entero de 0 a 100.");
            }
            $vistos[$codigo] = true;
            $pares[] = [$codigo, (int) $valor];
        }

        return $pares;
    }

    /** @return array{0:string,1:int} */
    private function validarRonda(array $entrada): array
    {
        $fecha = $this->texto($entrada, 'fecha');
        $valor = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if (!$valor || $valor->format('Y-m-d') !== $fecha) {
            throw new Invalido('La fecha no es válida.');
        }
        $ronda = $this->texto($entrada, 'ronda');
        if (!preg_match('/^[1-9][0-9]?$/D', $ronda)) {
            throw new Invalido('La ronda debe ser un número de 1 a 99.');
        }

        return [$fecha, (int) $ronda];
    }

    private function exigirRevision(Informe $informe, int $version): void
    {
        if ($informe->version !== $version) {
            throw new Conflicto('Estás trabajando sobre una versión antigua.');
        }
        if ($informe->estado !== Estado::EnRevision) {
            throw new Conflicto('El expediente ya no está en revisión.');
        }
    }

    private function releerCuenta(Cuenta $cuenta): Cuenta
    {
        return $this->repo->cuenta($cuenta->id) ?? throw new Prohibido('La cuenta ya no existe.');
    }

    /** El contenido de la clave se comprueba antes que la versión. */
    private function esReintento(string $clave, string $huella, Cuenta $cuenta): bool
    {
        $previa = $this->repo->buscarClave($clave);
        if ($previa === null) {
            return false;
        }
        if ((int) $previa['cuenta_id'] !== $cuenta->id || !hash_equals($previa['huella'], $huella)) {
            throw new Conflicto('La clave de envío ya se usó con otro contenido.');
        }

        return true;
    }

    private function huella(string $accion, int $recurso, array $contenido): string
    {
        return hash('sha256', json_encode([$accion, $recurso, $contenido], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    private function validarClave(string $clave): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $clave)) {
            throw new Invalido('Clave de envío no válida.');
        }
    }

    private function texto(array $entrada, string $campo): string
    {
        $valor = $entrada[$campo] ?? '';

        return is_string($valor) ? trim($valor) : '';
    }

    private function acotar(string $valor, int $maximo, string $campo): string
    {
        $valor = trim($valor);
        if (!mb_check_encoding($valor, 'UTF-8') || mb_strlen($valor) > $maximo) {
            throw new Invalido("El campo $campo admite hasta $maximo caracteres.");
        }

        return $valor;
    }
}
