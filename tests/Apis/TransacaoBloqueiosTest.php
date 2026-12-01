<?php

declare(strict_types=1);

namespace Husail\MovingPay\Tests\Apis;

use Http\Mock\Client as MockClient;
use Husail\MovingPay\Apis\Transacao;
use Husail\MovingPay\Dtos\Transacao\BloqueadasPaginacaoDto;
use Husail\MovingPay\Dtos\Transacao\TransacaoBloqueadaDto;
use Husail\MovingPay\HttpClient\HttpMethodsClient;
use Laminas\Diactoros\RequestFactory;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\StreamFactory;
use PHPUnit\Framework\TestCase;

final class TransacaoBloqueiosTest extends TestCase
{
    public function testRequisicoesEFormatosDeResposta(): void
    {
        $client = new MockClient();
        $api = new Transacao(new HttpMethodsClient($client, new RequestFactory(), new StreamFactory()));
        $client->addResponse(new JsonResponse(['mensagem' => 'Transação bloqueada com sucesso.']));
        $response = $api->bloquear(123, 'FRAUDE');
        self::assertSame('Transação bloqueada com sucesso.', $response->object()->mensagem);
        $request = $client->getLastRequest();
        self::assertSame('PUT', $request->getMethod());
        self::assertSame('/transacoes/bloquear', $request->getUri()->getPath());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame(['transaction_id' => 123, 'reason' => 'FRAUDE'], json_decode((string) $request->getBody(), true));

        $item = ['transaction_id' => 123, 'status' => 'BLOCK', 'amount' => 100, 'confirmation_date' => null];
        $client->addResponse(new JsonResponse(['status' => 200, 'message' => 'OK', 'transactions' => [
            'total' => 1, 'perPage' => 100, 'page' => 1, 'lastPage' => 1, 'data' => [$item],
        ]]));
        $response = $api->bloqueadas(['transaction_id' => 123, 'page' => 2]);
        self::assertSame('/transacoes/bloqueadas/listar', $client->getLastRequest()->getUri()->getPath());
        parse_str($client->getLastRequest()->getUri()->getQuery(), $query);
        self::assertSame(['transaction_id' => '123', 'page' => '2'], $query);
        $transactions = $response->object()->transactions;
        self::assertInstanceOf(BloqueadasPaginacaoDto::class, $transactions);
        self::assertInstanceOf(TransacaoBloqueadaDto::class, $transactions->data[0]);
        self::assertSame(123, $transactions->data[0]->transactionId);

        foreach ([[$item], []] as $items) {
            $client->addResponse(new JsonResponse(['status' => 200, 'message' => 'OK', 'transactions' => $items]));
            $mapped = $api->bloqueadas(['download' => 1])->object()->transactions;
            self::assertCount(count($items), $mapped);
            if ($items !== []) {
                self::assertInstanceOf(TransacaoBloqueadaDto::class, $mapped[0]);
            }
        }

        $client->addResponse(new JsonResponse(['mensagem' => 'OK', 'data' => [[
            'id' => 1, 'codigo_empresa' => 2, 'tipo' => 'transacoes', 'referencia_id' => 123,
            'situacao' => 'bloqueado', 'descricao' => 'FRAUDE', 'nome_usuario' => 'Usuario',
            'created_at' => '2026-04-12T12:10:00.000Z', 'updated_at' => '2026-04-12T12:10:00.000Z',
        ]]]));
        $response = $api->motivosBloqueios(['transaction_id' => 123]);
        self::assertSame('/transacoes/motivos-bloqueios', $client->getLastRequest()->getUri()->getPath());
        self::assertSame('transaction_id=123', $client->getLastRequest()->getUri()->getQuery());
        self::assertSame(123, $response->object()->data[0]->referenciaId);

        $client->addResponse(new JsonResponse(['mensagem' => 'Desbloqueada']));
        self::assertSame('Desbloqueada', $api->desbloquear(123, 'OK')->object()->mensagem);
        self::assertSame('/transacoes/desbloquear', $client->getLastRequest()->getUri()->getPath());
        self::assertSame(['transaction_id' => 123, 'reason' => 'OK'], json_decode((string) $client->getLastRequest()->getBody(), true));

        foreach ([null, 'OK'] as $motivo) {
            $client->addResponse(new JsonResponse(['status' => 200, 'message' => 'SOLICITACAO REALIZADA COM SUCESSO', 'description' => 'Até 30 minutos']));
            $response = $api->desbloquearBloqueada('00123', $motivo);
            self::assertSame('Até 30 minutos', $response->object()->description);
            self::assertSame('/transacoes/bloqueadas/desbloquear', $client->getLastRequest()->getUri()->getPath());
            $expected = ['transaction_code' => '00123'];
            if ($motivo !== null) {
                $expected['reason'] = $motivo;
            }
            self::assertSame($expected, json_decode((string) $client->getLastRequest()->getBody(), true));
        }

        $client->addResponse(new JsonResponse(['mensagem' => 'Não encontrada'], 404));
        $error = $api->bloquear(123, 'FRAUDE');
        self::assertSame(404, $error->status());
        self::assertSame('Não encontrada', $error->json('mensagem'));
    }
}
