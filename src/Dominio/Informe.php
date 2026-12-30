<?php
namespace App\Dominio;

final class Informe
{
    public function __construct(
        public readonly int $id,
        public readonly int $salaId,
        public readonly int $sedeId,
        public readonly int $autorId,
        public readonly int $version,
        public readonly Estado $estado,
    ) {
    }

    public static function desdeFila(array $f): self
    {
        return new self(
            (int) $f['id'],
            (int) $f['sala_id'],
            (int) $f['sede_id'],
            (int) $f['autor_id'],
            (int) $f['version'],
            Estado::from($f['estado']),
        );
    }
}
