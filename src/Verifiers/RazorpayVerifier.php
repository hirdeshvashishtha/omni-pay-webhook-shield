<?php

namespace HirdeshVashishtha\WebhookShield\Verifiers;

use HirdeshVashishtha\WebhookShield\Contracts\Verifier;
use Illuminate\Http\Request;

class RazorpayVerifier implements Verifier
{
    public function verify(Request $request, string $secret): bool
    {
        $signature = $request->header('X-Razorpay-Signature');
        if (! is_string($signature) || ! preg_match('/\A[0-9a-f]{64}\z/i', $signature)) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $request->getContent(), $secret), strtolower($signature));
    }
}
