<?php

namespace HirdeshVashishtha\WebhookShield\Http\Middleware;

use Closure;
use HirdeshVashishtha\WebhookShield\Contracts\Verifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use JsonException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class WebhookShield
{
    public function handle(Request $request, Closure $next, string $gateway): mixed
    {
        if (! $request->isMethod('POST')) {
            return response()->json(['error' => 'Method not allowed'], 405);
        }

        $verifiers = config('webhook-shield.verifiers', []);
        $class = $verifiers[$gateway] ?? null;
        if (! is_string($class) || ! is_subclass_of($class, Verifier::class)) {
            return response()->json(['error' => 'Unsupported gateway'], 404);
        }

        $secret = config('webhook-shield.secrets.' . $gateway);
        $ttl = (int) config('webhook-shield.idempotency_ttl', 86400);
        $lockTtl = (int) config('webhook-shield.lock_ttl', 60);
        if (! is_string($secret) || trim($secret) === '' || $ttl <= 0 || $lockTtl <= 0) {
            return $this->unavailable();
        }

        $verifier = app($class);
        if (! $verifier->verify($request, $secret)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        try {
            $payload = json_decode($request->getContent(), false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['error' => 'Invalid JSON'], 400);
        }
        if (! is_object($payload)) {
            return response()->json(['error' => 'Invalid JSON object'], 400);
        }

        $prefix = (string) config('webhook-shield.key_prefix', 'webhook-shield');
        $digest = hash('sha256', $gateway . "\0" . $request->getContent());
        $doneKey = $prefix . ':done:' . $digest;

        try {
            $cache = Cache::store(config('webhook-shield.cache_store', 'redis'));
            $lock = $cache->lock($prefix . ':lock:' . $digest, $lockTtl);
            if (! $lock->get()) {
                return $this->unavailable();
            }
        } catch (Throwable) {
            return $this->unavailable();
        }

        try {
            try {
                if ($cache->has($doneKey)) {
                    return response()->json(['received' => true, 'duplicate' => true]);
                }
            } catch (Throwable) {
                return $this->unavailable();
            }

            $response = $next($request);
            if ($response instanceof Response && $response->isSuccessful()) {
                try {
                    if ($cache->put($doneKey, true, $ttl) === false) {
                        return $this->unavailable();
                    }
                } catch (Throwable) {
                    return $this->unavailable();
                }
            }

            return $response;
        } finally {
            try {
                $lock->release();
            } catch (Throwable) {
                // The lock expires after lock_ttl if Redis is unavailable.
            }
        }
    }

    private function unavailable(): Response
    {
        return response()->json(['error' => 'Webhook temporarily unavailable'], 503, ['Retry-After' => '5']);
    }
}
