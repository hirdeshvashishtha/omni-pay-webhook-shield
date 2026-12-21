<?php

namespace HirdeshVashishtha\WebhookShield\Verifiers;

use HirdeshVashishtha\WebhookShield\Contracts\Verifier;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\WebhookSignature;

class StripeVerifier implements Verifier
{
    public function verify(Request $request, string $secret): bool
    {
        $signature = $request->header('Stripe-Signature');
        $tolerance = (int) config('webhook-shield.timestamp_tolerance', 300);
        if (! is_string($signature) || $tolerance <= 0) {
            return false;
        }

        try {
            return WebhookSignature::verifyHeader($request->getContent(), $signature, $secret, $tolerance);
        } catch (SignatureVerificationException) {
            return false;
        }
    }
}
