<?php
namespace App\Reporte;

use App\RepositorioPDO;

/** Una sola consulta y un solo cálculo de totales para las dos salidas. */
abstract class Reporte
{
    public function __construct(private RepositorioPDO $repo)
    {
    }

    public function filtrar(int $sedeId, string $desde, string $hasta): array
    {
        return $this->repo->resumen($sedeId, $desde, $hasta);
    }

    public function totales(array $filas): array
    {
        return [
            'informes' => (int) array_sum(array_column($filas, 'informes')),
            'alertas' => (int) array_sum(array_column($filas, 'alertas')),
            'en_rango' => (int) array_sum(array_column($filas, 'en_rango')),
        ];
    }

    abstract public function renderizar(array $filas): string;
}
