<?php

use Illuminate\Support\Facades\Cache;

function deliverWebhook($test, string $gateway, string $body, array $headers)
{
    return $test->call('POST', '/hooks/' . $gateway, [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        ...$headers,
    ], $body);
}

function razorpayHeaders(string $body): array
{
    return ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'test-secret')];
}

it('verifies Razorpay and suppresses a successful duplicate', function () {
    $body = '{"event":"payment.captured","id":"evt_1"}';
    deliverWebhook($this, 'razorpay', $body, razorpayHeaders($body))->assertOk();
    deliverWebhook($this, 'razorpay', $body, razorpayHeaders($body))
        ->assertOk()->assertJson(['duplicate' => true]);
    expect(app('handled'))->toBe(1);
});

it('rejects altered bodies and missing signatures', function () {
    $body = '{"event":"payment.captured"}';
    deliverWebhook($this, 'razorpay', '{"event":"changed"}', razorpayHeaders($body))->assertStatus(401);
    deliverWebhook($this, 'razorpay', $body, [])->assertStatus(401);
    expect(app('handled'))->toBe(0);
});

it('allows a retry after a handler failure', function () {
    $body = '{"id":"retry"}';
    config(['test.handler_status' => 500]);
    deliverWebhook($this, 'razorpay', $body, razorpayHeaders($body))->assertStatus(500);
    config(['test.handler_status' => 200]);
    deliverWebhook($this, 'razorpay', $body, razorpayHeaders($body))->assertOk();
    expect(app('handled'))->toBe(2);
});

it('returns a retryable response while the Redis lock is held', function () {
    $body = '{"id":"locked"}';
    $key = config('webhook-shield.key_prefix') . ':lock:' . hash('sha256', "razorpay\0" . $body);
    $lock = Cache::store('redis')->lock($key, 60);
    expect($lock->get())->toBeTrue();
    try {
        deliverWebhook($this, 'razorpay', $body, razorpayHeaders($body))->assertStatus(503);
        expect(app('handled'))->toBe(0);
    } finally {
        $lock->release();
    }
});

it('verifies Cashfree timestamp and raw body', function () {
    $body = '{"type":"PAYMENT_SUCCESS_WEBHOOK"}';
    $timestamp = (string) (time() * 1000);
    $headers = [
        'HTTP_X_WEBHOOK_TIMESTAMP' => $timestamp,
        'HTTP_X_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', $timestamp . $body, 'test-secret', true)),
    ];
    deliverWebhook($this, 'cashfree', $body, $headers)->assertOk();
    $headers['HTTP_X_WEBHOOK_TIMESTAMP'] = '1000000000000';
    deliverWebhook($this, 'cashfree', $body, $headers)->assertStatus(401);
});

it('verifies Stripe signatures and rejects stale timestamps', function () {
    $body = '{"id":"evt_stripe"}';
    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'test-secret');
    deliverWebhook($this, 'stripe', $body, [
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ])->assertOk();

    $timestamp -= 1000;
    $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'test-secret');
    deliverWebhook($this, 'stripe', $body, [
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ])->assertStatus(401);
});

it('fails closed for missing secrets and malformed JSON', function () {
    config(['webhook-shield.secrets.razorpay' => null]);
    deliverWebhook($this, 'razorpay', '{}', razorpayHeaders('{}'))->assertStatus(503);
    config(['webhook-shield.secrets.razorpay' => 'test-secret']);
    deliverWebhook($this, 'razorpay', '{', razorpayHeaders('{'))->assertStatus(400);
    expect(app('handled'))->toBe(0);
});

it('supports the documented custom HMAC scheme', function () {
    $body = '{"id":"custom"}';
    deliverWebhook($this, 'custom', $body, [
        'HTTP_X_WEBHOOK_SIGNATURE' => hash_hmac('sha256', $body, 'test-secret'),
    ])->assertOk();
});
