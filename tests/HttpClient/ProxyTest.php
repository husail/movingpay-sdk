<?php

declare(strict_types=1);

namespace Husail\MovingPay\Tests\HttpClient;

use Husail\MovingPay\Client;
use Husail\MovingPay\Configuration\ClientCredentialsConfiguration;
use Husail\MovingPay\Configuration\MovingPayConfiguration;
use Husail\MovingPay\Configuration\MtlsConfiguration;
use Husail\MovingPay\HttpClient\Builder;
use Husail\MovingPay\HttpClient\CurlMtlsClientFactory;
use Laminas\Diactoros\RequestFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;

final class ProxyTest extends TestCase
{
    public function testProxyOptionsPreserveMtlsAndTls(): void
    {
        $mtls = new MtlsConfiguration(__FILE__, __FILE__, __FILE__);
        $client = CurlMtlsClientFactory::create($mtls, 'http://127.0.0.1:3128');
        $options = (new \ReflectionProperty($client, 'curlOptions'))->getValue($client);
        self::assertSame('http://127.0.0.1:3128', $options[CURLOPT_PROXY]);
        self::assertSame('', $options[CURLOPT_NOPROXY]);
        self::assertSame(__FILE__, $options[CURLOPT_SSLCERT]);
        self::assertSame(__FILE__, $options[CURLOPT_SSLKEY]);
        self::assertSame(__FILE__, $options[CURLOPT_CAINFO]);
        self::assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        self::assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);

        $tokenClient = CurlMtlsClientFactory::createDefault('http://127.0.0.1:3128');
        $options = (new \ReflectionProperty($tokenClient, 'curlOptions'))->getValue($tokenClient);
        self::assertSame('http://127.0.0.1:3128', $options[CURLOPT_PROXY]);
        self::assertSame('', $options[CURLOPT_NOPROXY]);
        self::assertArrayNotHasKey(CURLOPT_SSLCERT, $options);
    }

    public function testUnsetProxyPreservesDefaults(): void
    {
        foreach ([null, ''] as $proxy) {
            $client = CurlMtlsClientFactory::createDefault($proxy);
            $options = (new \ReflectionProperty($client, 'curlOptions'))->getValue($client);
            self::assertArrayNotHasKey(CURLOPT_PROXY, $options);
            self::assertArrayNotHasKey(CURLOPT_NOPROXY, $options);
        }
    }

    public function testUnavailableProxyDoesNotFallBack(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        self::assertNotFalse($socket);
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $client = CurlMtlsClientFactory::createDefault('http://' . $address);
        $request = (new RequestFactory())->createRequest('GET', 'https://127.0.0.1/');
        $this->expectException(ClientExceptionInterface::class);
        $client->sendRequest($request);
    }

    public function testCustomBuilderWithExplicitProxyIsRejected(): void
    {
        $configuration = new MovingPayConfiguration(
            new ClientCredentialsConfiguration('id', 'secret', 'https://example.com/token'),
            new MtlsConfiguration(__FILE__, __FILE__),
            'customer',
            proxy: 'http://127.0.0.1:3128'
        );
        $this->expectException(\InvalidArgumentException::class);
        new Client($configuration, new Builder(CurlMtlsClientFactory::createDefault()));
    }
}
