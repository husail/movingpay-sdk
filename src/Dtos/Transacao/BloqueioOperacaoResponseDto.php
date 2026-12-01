<?php

declare(strict_types=1);

namespace Husail\MovingPay\Dtos\Transacao;

use Husail\MovingPay\Dtos\BaseDto;

class BloqueioOperacaoResponseDto extends BaseDto
{
    public string $mensagem;
}
