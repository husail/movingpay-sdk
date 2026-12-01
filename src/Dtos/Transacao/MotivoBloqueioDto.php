<?php

declare(strict_types=1);

namespace Husail\MovingPay\Dtos\Transacao;

use Husail\MovingPay\Dtos\BaseDto;

class MotivoBloqueioDto extends BaseDto
{
    public int $id;
    public int $codigoEmpresa;
    public string $tipo;
    public int $referenciaId;
    public string $situacao;
    public string $descricao;
    public ?string $nomeUsuario = null;
    public ?\DateTimeImmutable $createdAt = null;
    public ?\DateTimeImmutable $updatedAt = null;
}
