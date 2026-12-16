<?php

namespace App\Enums;

enum MovementType: string
{
    case Entrada = 'entrada';
    case Saida = 'saida';
    case Transferencia = 'transferencia';
}
