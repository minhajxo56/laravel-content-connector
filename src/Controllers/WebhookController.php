<?php

declare(strict_types=1);

namespace SaasHub\ContentConnector\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use SaasHub\ContentConnector\Exceptions\MappingException;
use SaasHub\ContentConnector\Services\PayloadTransformerService;
use Throwable;

class WebhookController extends Controller
{
    public function __construct(
        private readonly PayloadTransformerService $transformer
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->input('payload');
        $event = $request->input('event');

        if (empty($payload) || !is_array($payload)) {
            return response()->json(['error' => 'Malformed payload.'], 400);
        }

        try {
            if ($event === 'article.published' || $event === 'article.updated') {
                $this->transformer->process($payload);
            }

            // Note: article.deleted event logic would go here

            return response()->json(['status' => 'success', 'message' => 'Payload processed successfully.']);
            
        } catch (MappingException $e) {
            // Client error: They haven't set up their tables correctly
            Log::warning('Content Connector Mapping Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 400);
            
        } catch (Throwable $e) {
            // System error: Database failure or missing columns
            Log::error('Content Connector Critical Error: ' . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error during processing.'], 500);
        }
    }
}