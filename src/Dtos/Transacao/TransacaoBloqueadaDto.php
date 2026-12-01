<?php

declare(strict_types=1);

namespace Husail\MovingPay\Dtos\Transacao;

use Husail\MovingPay\Dtos\BaseDto;

class TransacaoBloqueadaDto extends BaseDto
{
    public int $transactionId;
    public string $status;
    public ?int $acquirerId = null;
    public ?string $acquirerName = null;
    public ?string $authorizationCode = null;
    public ?string $tefNsu = null;
    public ?string $nsu = null;
    public int $amount;
    public ?int $installments = null;
    public ?int $merchantId = null;
    public ?string $merchantName = null;
    public ?string $merchantDocumentNumber = null;
    public ?string $cardHolderName = null;
    public ?string $cardNumber = null;
    public ?string $cardBrand = null;
    public ?string $paymentMethod = null;
    public ?string $captureMethod = null;
    public ?string $capturePartner = null;
    public ?string $deviceSerialNumber = null;
    public ?int $ecommerce = null;
    public ?\DateTimeImmutable $startDate = null;
    public ?\DateTimeImmutable $finishDate = null;
    public ?\DateTimeImmutable $confirmationDate = null;
    public ?\DateTimeImmutable $paymentDate = null;
    public ?\DateTimeImmutable $createdAt = null;
    public ?\DateTimeImmutable $updatedAt = null;
}
