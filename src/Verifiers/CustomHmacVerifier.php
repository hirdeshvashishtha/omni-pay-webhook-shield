<?php

namespace HirdeshVashishtha\WebhookShield\Verifiers;

use HirdeshVashishtha\WebhookShield\Contracts\Verifier;
use Illuminate\Http\Request;

class CustomHmacVerifier implements Verifier
{
    public function verify(Request $request, string $secret): bool
    {
        $signature = $request->header('X-Webhook-Signature');
        if (! is_string($signature) || ! preg_match('/\A[0-9a-f]{64}\z/i', $signature)) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $request->getContent(), $secret), strtolower($signature));
    }
}
