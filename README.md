# Omni-Pay Webhook Shield

Laravel middleware for verifying payment webhook signatures and suppressing repeated successful deliveries using a shared cache lock.

## Supported signatures

| Gateway | Verification |
| --- | --- |
| Razorpay | HMAC-SHA256 of the raw body, hex encoded |
| Cashfree Payments | Base64 HMAC-SHA256 of timestamp followed by raw body |
| Stripe | Stripe PHP SDK signature verification with timestamp tolerance |
| Custom | HMAC-SHA256 of raw body in `X-Webhook-Signature`, hex encoded |

SBIePay and PayU require a merchant-specific verification contract. They are disabled until a verified adapter is supplied. Never substitute the custom scheme for a gateway's documented protocol.

## Requirements

- PHP 8.2 or newer and Laravel 12
- A shared Redis cache store with atomic locks
- PHP Redis extension or another Laravel-supported Redis client

## Installation

For a release published to Packagist, install with Composer. If the package is not published, add this repository as a VCS source in your application first.

```bash
composer config repositories.omni-pay vcs https://github.com/hirdeshvashishtha/omni-pay-webhook-shield
composer require hirdeshvashishtha/omni-pay-webhook-shield:dev-main
php artisan vendor:publish --tag=webhook-shield-config
```

Use a reviewed tagged version for production. Set only the secrets needed by your routes in the application environment.

```dotenv
RAZORPAY_WEBHOOK_SECRET=
CASHFREE_WEBHOOK_SECRET=
STRIPE_WEBHOOK_SECRET=
CUSTOM_WEBHOOK_SECRET=
WEBHOOK_SHIELD_CACHE_STORE=redis
WEBHOOK_SHIELD_TTL=86400
WEBHOOK_SHIELD_LOCK_TTL=60
WEBHOOK_SHIELD_TOLERANCE=300
```

Register the middleware on a POST route in `routes/api.php`.

```php
Route::post('/webhooks/razorpay', [PaymentWebhookController::class, 'handle'])
    ->middleware('webhook.shield:razorpay');
```

Replace the gateway with `cashfree`, `stripe` or `custom` when appropriate. The provider is discovered automatically. Keep webhook secrets outside source control. Configure Laravel's Redis connection and cache store before receiving traffic.

## Behavior and limitations

Signature validation uses the exact raw request body. Cashfree timestamps are interpreted as milliseconds. Cashfree and Stripe reject timestamps outside the configured tolerance. Confirm retry behavior and choose a suitable tolerance for your integration. Razorpay's signature does not include a timestamp.

The cache key hashes the gateway and exact body bytes. Successful 2xx responses are cached for the configured TTL. Concurrent deliveries receive 503 while the lock is held, and failed handlers can be retried. Configure the lock TTL to exceed the maximum handler duration. Cache outages fail closed.

This is a short-lived duplicate suppression layer. It cannot guarantee exactly-once processing after a crash, lock expiry, cache eviction, changed body serialization or TTL expiry. For payment processing, use a durable database inbox with a unique gateway event identifier and transactional business constraints. Acknowledge only after durable acceptance. Verify order, amount, currency and payment status against trusted records before fulfilment. Use separate cache prefixes for independent applications and endpoints.

## Custom gateway adapters

Implement `HirdeshVashishtha\WebhookShield\Contracts\Verifier` and register the class under `verifiers` in the published configuration. Add the matching entry under `secrets`. Verify the vendor's current signing contract and test with official sandbox fixtures before enabling it.

## Development

```bash
composer install
php vendor/bin/pest
php vendor/bin/phpstan analyse
composer audit
```

Tests require a local Redis instance at `127.0.0.1:6379` or the address set by `REDIS_HOST` and `REDIS_PORT`. CI exercises synthetic signatures, invalid requests, retries and Redis lock contention. Run gateway sandbox tests and review the integration before handling live payments.

## References

- [Razorpay webhook validation](https://razorpay.com/docs/webhooks/validate-test/)
- [Cashfree signature verification](https://www.cashfree.com/docs/payments/online/webhooks/signature-verification)
- [Stripe webhook signatures](https://docs.stripe.com/webhooks/signature)

## License

MIT
