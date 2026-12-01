<?php

declare(strict_types=1);

namespace Husail\MovingPay\Dtos\Transacao;

use Husail\MovingPay\Dtos\BaseDto;

class BloqueadasPaginacaoDto extends BaseDto
{
    public int $total;
    public int $perPage;
    public int $page;
    public int $lastPage;
    /** @var list<TransacaoBloqueadaDto> */
    public array $data;
}
