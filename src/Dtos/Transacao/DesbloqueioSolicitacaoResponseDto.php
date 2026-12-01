<?php

declare(strict_types=1);

namespace Husail\MovingPay\Dtos\Transacao;

use Husail\MovingPay\Dtos\BaseDto;

class DesbloqueioSolicitacaoResponseDto extends BaseDto
{
    public int $status;
    public string $message;
    public string $description;
}
