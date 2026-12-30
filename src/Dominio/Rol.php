<?php
namespace App\Dominio;

enum Rol: string
{
    case Operador = 'operador';
    case Supervisor = 'supervisor';
    case Auditoria = 'auditoria';
}
