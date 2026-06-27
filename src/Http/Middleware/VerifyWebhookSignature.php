<?php

declare(strict_types=1);

namespace SaasHub\ContentConnector\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('content-connector.webhook_secret');

        if (empty($secret)) {
            return response()->json([
                'error' => 'Webhook secret is not configured on the client application.'
            ], 500);
        }

        $signature = $request->header('X-Hub-Signature');

        if (empty($signature)) {
            return response()->json(['error' => 'Missing signature header.'], 401);
        }

        // Calculate the expected signature based on the raw JSON payload
        $computedSignature = hash_hmac('sha256', $request->getContent(), $secret);

        if (!hash_equals($computedSignature, $signature)) {
            return response()->json(['error' => 'Invalid payload signature.'], 401);
        }

        return $next($request);
    }
}