<?php
namespace App\Dominio;

use InvalidArgumentException;

/**
 * Mediana exacta de humedades enteras. Se guarda el doble (un entero),
 * así 39,5 es 79 y se compara sin redondear ni usar coma flotante.
 */
final class Mediana
{
    public const MINIMO = 40;
    public const MAXIMO = 60;

    private function __construct(public readonly int $doble)
    {
    }

    /** @param list<int> $valores */
    public static function de(array $valores): self
    {
        if ($valores === []) {
            throw new InvalidArgumentException('No hay valores.');
        }
        sort($valores, SORT_NUMERIC);
        $n = count($valores);
        // Índices desde cero: con 4 valores los centros son 1 y 2; con 3 ambos son 1.
        return new self($valores[intdiv($n - 1, 2)] + $valores[intdiv($n, 2)]);
    }

    /** Fuera del intervalo cerrado [40, 60]. */
    public function fueraDeRango(): bool
    {
        return $this->doble < 2 * self::MINIMO || $this->doble > 2 * self::MAXIMO;
    }

    /** Texto para DECIMAL(4,1), por ejemplo "60.5". */
    public function decimal(): string
    {
        return intdiv($this->doble, 2) . ($this->doble % 2 ? '.5' : '.0');
    }
}
