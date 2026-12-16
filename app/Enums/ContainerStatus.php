<?php

namespace App\Enums;

enum ContainerStatus: string
{
    case Disponivel = 'disponivel';
    case EmOperacao = 'em_operacao';
    case Inativo = 'inativo';
}
