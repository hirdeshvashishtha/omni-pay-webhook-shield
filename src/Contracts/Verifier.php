<?php

namespace HirdeshVashishtha\WebhookShield\Contracts;

use Illuminate\Http\Request;

interface Verifier
{
    public function verify(Request $request, string $secret): bool;
}
