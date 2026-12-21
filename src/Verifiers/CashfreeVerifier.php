<?php

namespace HirdeshVashishtha\WebhookShield\Verifiers;

use HirdeshVashishtha\WebhookShield\Contracts\Verifier;
use Illuminate\Http\Request;

class CashfreeVerifier implements Verifier
{
    public function verify(Request $request, string $secret): bool
    {
        $signature = $request->header('X-Webhook-Signature');
        $timestamp = $request->header('X-Webhook-Timestamp');
        $tolerance = (int) config('webhook-shield.timestamp_tolerance', 300);
        if (! is_string($signature) || ! is_string($timestamp)
            || ! preg_match('/\A[0-9]{13}\z/', $timestamp) || $tolerance <= 0
            || abs((int) $timestamp - time() * 1000) > $tolerance * 1000) {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $timestamp . $request->getContent(), $secret, true));

        return hash_equals($expected, $signature);
    }
}
