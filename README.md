# MovingPay PHP SDK

PHP SDK for the MovingPay Backoffice API using OAuth 2.0 client credentials and mTLS.

## Requirements

- PHP 8.1+
- PHP cURL extension with OpenSSL 1.1.1+ support
- A MovingPay `client_id` and `client_secret`
- The mTLS certificate (`.pem`) issued by MovingPay and its matching private key (`.key`)
- An authorized public outbound IP address

Never commit the certificate, private key, access tokens, or client secret.

## Installation

```bash
composer require husail/movingpay-sdk
```

## PHP usage

```php
use Husail\MovingPay\Client;
use Husail\MovingPay\Configuration\ClientCredentialsConfiguration;
use Husail\MovingPay\Configuration\MovingPayConfiguration;
use Husail\MovingPay\Configuration\MtlsConfiguration;

$configuration = new MovingPayConfiguration(
    credentials: new ClientCredentialsConfiguration(
        clientId: $_ENV['MOVINGPAY_CLIENT_ID'],
        clientSecret: $_ENV['MOVINGPAY_CLIENT_SECRET'],
    ),
    mtls: new MtlsConfiguration(
        certificatePath: '/run/secrets/movingpay-client.pem',
        privateKeyPath: '/run/secrets/movingpay-client.key',
    ),
    customerId: $_ENV['MOVINGPAY_CUSTOMER_ID'],
);

$client = new Client($configuration);
$response = $client->estabelecimento->todos();
```

The SDK obtains and caches an access token automatically. Pass a PSR-16 cache implementation as the fifth argument to `Client` to share tokens between processes.

## Transaction blocks

```php
$response = $client->transacao->bloquear(67314458, 'SUSPEITA DE FRAUDE');
if ($response->successful()) {
    $message = $response->object()->mensagem;
}

$blocked = $client->transacao->bloqueadas(['transaction_id' => 67314458]);
$history = $client->transacao->motivosBloqueios(['transaction_id' => 67314458]);
$direct = $client->transacao->desbloquear(67314458, 'SUSPEITA DESCARTADA');
$request = $client->transacao->desbloquearBloqueada('67314458', 'SUSPEITA DESCARTADA');
```

Inspect `status()` and `json()` for API errors; transport exceptions propagate to the caller. A transport failure does not establish whether the API processed the request. The `motivosBloqueios` endpoint returns block/unblock history, not a catalog of allowed reasons.

For `bloqueadas`, `transactions` is paginated by default and is an array when `download=1`. Without `period=personal` the listing has no date limit. It excludes approved transactions with only an individual installment blocked. The two unblock methods are distinct: a successful `desbloquearBloqueada` response acknowledges a request which may take up to 30 minutes to process, rather than confirming completion.

## Laravel

Publish the configuration:

```bash
php artisan vendor:publish --provider="Husail\MovingPay\MovingPayServiceProvider"
```

Configure the environment:

```dotenv
MOVINGPAY_BASE_URI=https://api-backoffice-mtls.movingpay.com.br/api/v3
MOVINGPAY_TOKEN_URI=https://sso.movingpay.com.br/realms/prd-movingpay/protocol/openid-connect/token
MOVINGPAY_CLIENT_ID=
MOVINGPAY_CLIENT_SECRET=
MOVINGPAY_CUSTOMER_ID=
MOVINGPAY_MTLS_CERT=/run/secrets/movingpay-client.pem
MOVINGPAY_MTLS_KEY=/run/secrets/movingpay-client.key
MOVINGPAY_MTLS_CA_BUNDLE=

# Optional shared token cache
MOVINGPAY_TOKEN_CACHE_STORE=redis
MOVINGPAY_TOKEN_CACHE_KEY=movingpay:access-token
MOVINGPAY_TOKEN_REFRESH_SKEW=60
```

Refresh the cached token proactively:

```bash
php artisan movingpay:refresh-token
```

Schedule it in the consuming application:

```php
Schedule::command('movingpay:refresh-token')->everyMinute()->withoutOverlapping();
```

The SDK still refreshes a missing or expired token on demand, so the scheduler is not a single point of failure.

## Migration from static tokens

Static `MOVINGPAY_TOKEN` and `Authentication` are no longer supported. Configure OAuth credentials, the MovingPay customer ID, and mTLS paths instead.

## Security

TLS server verification is always enabled. The built-in log formatter redacts authorization headers and OAuth token fields. Configure certificates outside public application directories and rotate them before their MovingPay expiration date.

## Proxy

Optional outbound proxy support.

- Environment: set `MOVINGPAY_PROXY` to an HTTP or HTTPS URI (e.g. `http://127.0.0.1:3128`) to route OAuth and API traffic through the proxy.
- Programmatic configuration: set the named `proxy:` field in `MovingPayConfiguration`.
- Transport: the SDK uses an HTTP CONNECT tunnel for HTTPS destinations; the proxy itself may use HTTP or HTTPS.
- mTLS: the client certificate/private key continue to be used for the final connection to MovingPay.
- No fallback: when a proxy is explicitly configured, the SDK will not fall back to a direct (non-proxy) connection.
- Custom builder: a custom HTTP client/builder is incompatible with an explicit proxy configuration; rely on the SDK default HTTP client construction when using the proxy.
- Not configured: when `MOVINGPAY_PROXY` / `proxy:` is not set, the current behavior is preserved.

## License

Licensed under the [MIT License](LICENSE.md).
