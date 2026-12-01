<?php

declare(strict_types=1);

namespace Husail\MovingPay\Dtos\Transacao;

use Husail\MovingPay\Dtos\BaseDto;

class BloqueadasResponseDto extends BaseDto
{
    public int $status;
    public string $message;
    /** @var BloqueadasPaginacaoDto|list<TransacaoBloqueadaDto> */
    public BloqueadasPaginacaoDto|array $transactions;
}
