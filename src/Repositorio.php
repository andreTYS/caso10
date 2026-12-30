<?php
namespace App;

use App\Dominio\Cuenta;
use App\Dominio\Informe;

interface Repositorio
{
    public function transaccion(callable $operacion): mixed;

    public function cuenta(int $id): ?Cuenta;
    public function informe(int $id): ?Informe;
    public function sala(int $id): ?array;
    public function sensoresDeSala(int $salaId): array;

    public function bloquearSala(int $salaId): void;
    public function bloquear(int $informeId): ?Informe;
    /** @return list<array{origen_id:int,sensor_id:int,codigo:string,humedad:int,activo:bool}> */
    public function bloquearLecturas(int $informeId, int $version): array;
    public function buscarClave(string $clave): ?array;

    public function existeRonda(int $salaId, string $fecha, int $ronda): bool;
    public function crearInforme(int $salaId, int $sedeId, int $autorId, string $fecha, int $ronda, string $ahora): int;
    public function nuevaVersion(int $informeId, int $version): void;
    /** @param array<int,int> $lecturas sensorId => humedad */
    public function guardarLecturas(int $informeId, int $version, array $lecturas): void;
    /** Guarda resultado y detalle y deja el informe confirmado. Devuelve el id del resultado. */
    public function guardar(array $resultado): int;
    public function marcarDevuelto(int $informeId): void;
    public function registrarHistorial(int $informeId, int $version, int $cuentaId, string $accion, string $motivo, string $fecha): int;
    public function registrarConfirmacion(string $clave, string $huella, int $cuentaId, string $accion, int $informeId, int $version, int $resultadoId, string $fecha): void;
}
