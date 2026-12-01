<?php

declare(strict_types=1);

namespace Husail\MovingPay\Dtos\Transacao;

use Husail\MovingPay\Dtos\BaseDto;

class MotivosBloqueiosResponseDto extends BaseDto
{
    public string $mensagem;
    /** @var list<MotivoBloqueioDto> */
    public array $data;
}
