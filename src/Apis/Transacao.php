<?php

declare(strict_types=1);

/*
 * This file is part of the MovingPay SDK.
 *
 * (c) Victor Danilo <victordanilo_cs@live.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Husail\MovingPay\Apis;

use Psr\Http\Client\ClientExceptionInterface;
use Husail\MovingPay\HttpClient\RequestOptions;
use Husail\MovingPay\HttpClient\Message\Response;
use Husail\MovingPay\Dtos\Transacao\ParcelaResponseDto;
use Husail\MovingPay\Dtos\Transacao\TransacaoResponseDto;
use Husail\MovingPay\Dtos\Transacao\BloqueadasResponseDto;
use Husail\MovingPay\Dtos\Transacao\BloqueioOperacaoResponseDto;
use Husail\MovingPay\Dtos\Transacao\MotivosBloqueiosResponseDto;
use Husail\MovingPay\Dtos\Transacao\DesbloqueioSolicitacaoResponseDto;

final class Transacao extends AbstractApi
{
    /**
     * Consultar Transações.
     *
     * Filtros opcionais para busca de transações:
     * - start_date (string, opcional): Data do início da venda (formato YYYY-MM-DD).
     * - finish_date (string, opcional): Data do fim da venda (formato YYYY-MM-DD).
     * - NSU (string, opcional): Identificador NSU da transação.
     * - LojaID (string, opcional): Código de identificação da loja.
     * - Situacao (string|list<string>, opcional): Uma situação ou lista de situações:
     *   - APPR: transação aprovada.
     *   - PEDT: transação pendente.
     *   - DECL: transação negada.
     *   - REFD: transação desfeita.
     *   - DEVOL: transação devolvida.
     *   - CANCEL: transação cancelada.
     *   - CONST: transação contestada.
     *   - BLOCK: aprovadas e bloqueadas que tenham parcela bloqueada.
     *   - PARCIAL: aprovadas com valor devolvido maior que zero.
     *   - SPLITED: transação dividida.
     *   BLOCK e PARCIAL aplicam regras próprias em vez de comparar o campo de
     *   situação. Se uma lista contiver um deles, sua regra vale para toda a operação.
     * - Bandeira (string, opcional): Bandeira do cartão.
     * - Adquirente (string, opcional): Código de cadastro das adquirentes.
     * - TipoTransacao (int, opcional): Tipo da transação (0: Presencial, 1: E-Commerce).
     * - capture_method (string, opcional): Forma de captura da transação.
     * - capture_partner (string, opcional): Provedor da transação.
     * - orderby (string, opcional): Campo para ordenação dos resultados (ex: start_date,asc).
     * - page (int, opcional): Número da página para paginação.
     * - limit (int, opcional): Número máximo de itens por página.
     *
     * @param array{
     * start_date?: string,
     * finish_date?: string,
     * NSU?: string,
     * LojaID?: string,
     * Situacao?: string|list<string>,
     * Bandeira?: string,
     * Adquirente?: string,
     * TipoTransacao?: int,
     * capture_method?: string,
     * capture_partner?: string,
     * orderby?: string,
     * page?: int,
     * limit?: int
     * } $filters
     * @return Response
     *
     * @throws ClientExceptionInterface
     */
    public function todos(array $filters = []): Response
    {
        $response = $this->httpClient->get('/transacoes', [
            RequestOptions::QUERY => $filters,
        ]);

        return $response->setResponseDto(TransacaoResponseDto::class);
    }

    /**
     * Consultar Parcelas de uma Transação.
     *
     * @param int $transacaoId ID da transação para consultar as parcelas.
     * @return Response
     *
     * @throws ClientExceptionInterface
     */
    public function parcelas(int $transacaoId): Response
    {
        $response = $this->httpClient->get('/transacoes/parcelas', [
            RequestOptions::QUERY => [
                'transacaoId' => $transacaoId,
            ],
        ]);

        return $response->setResponseDto(ParcelaResponseDto::class);
    }

    /** Bloqueia uma transação informando o motivo. @throws ClientExceptionInterface */
    public function bloquear(int $transacaoId, string $motivo): Response
    {
        return $this->httpClient->put('/transacoes/bloquear', [
            RequestOptions::HEADERS => ['Content-Type' => 'application/json'],
            RequestOptions::BODY => json_encode(['transaction_id' => $transacaoId, 'reason' => $motivo], JSON_THROW_ON_ERROR),
        ])->setResponseDto(BloqueioOperacaoResponseDto::class);
    }

    /**
     * Consulta transações bloqueadas. Sem period=personal não há recorte de data.
     * download=1 retorna transactions como lista em vez de paginação.
     *
     * @param array{period?: string, start_date?: string, finish_date?: string, filter_date_by?: string, merchant?: string, transaction_id?: int, nsu?: string, tef_nsu?: string, card_brand?: string, acquirer_id?: int, capture_partner?: string, download?: int, page?: int, limit?: int} $filters
     *
     * @throws ClientExceptionInterface
     */
    public function bloqueadas(array $filters = []): Response
    {
        return $this->httpClient->get('/transacoes/bloqueadas/listar', [
            RequestOptions::QUERY => $filters,
        ])->setResponseDto(BloqueadasResponseDto::class);
    }

    /**
     * Consulta registros de motivos de bloqueio e desbloqueio, não um catálogo de motivos.
     *
     * @param array{transaction_id?: int, payables_id?: int, status?: string} $filters
     *
     * @throws ClientExceptionInterface
     */
    public function motivosBloqueios(array $filters = []): Response
    {
        return $this->httpClient->get('/transacoes/motivos-bloqueios', [
            RequestOptions::QUERY => $filters,
        ])->setResponseDto(MotivosBloqueiosResponseDto::class);
    }

    /** Desbloqueia uma transação informando o motivo. @throws ClientExceptionInterface */
    public function desbloquear(int $transacaoId, string $motivo): Response
    {
        return $this->httpClient->put('/transacoes/desbloquear', [
            RequestOptions::HEADERS => ['Content-Type' => 'application/json'],
            RequestOptions::BODY => json_encode(['transaction_id' => $transacaoId, 'reason' => $motivo], JSON_THROW_ON_ERROR),
        ])->setResponseDto(BloqueioOperacaoResponseDto::class);
    }

    /**
     * Solicita o desbloqueio por código ou NSU TEF. Um 200 não confirma o processamento.
     *
     * @throws ClientExceptionInterface
     */
    public function desbloquearBloqueada(string $codigo, ?string $motivo = null): Response
    {
        $body = ['transaction_code' => $codigo];
        if ($motivo !== null) {
            $body['reason'] = $motivo;
        }

        return $this->httpClient->put('/transacoes/bloqueadas/desbloquear', [
            RequestOptions::HEADERS => ['Content-Type' => 'application/json'],
            RequestOptions::BODY => json_encode($body, JSON_THROW_ON_ERROR),
        ])->setResponseDto(DesbloqueioSolicitacaoResponseDto::class);
    }
}
