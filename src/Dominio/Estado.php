<?php
namespace App\Dominio;

enum Estado: string
{
    case EnRevision = 'en_revision';
    case Devuelto = 'devuelto';
    case Confirmado = 'confirmado';
}
