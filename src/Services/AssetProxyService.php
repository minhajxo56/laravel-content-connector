<?php

declare(strict_types=1);

namespace SaasHub\ContentConnector\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AssetProxyService
{
    public function localizeHtmlContent(string $html): string
    {
        $saasUrl = rtrim(config('content-connector.saas_url', ''), '/');

        if (empty($saasUrl) || empty($html)) {
            return $html;
        }

        // Match all <img> tags and extract the src attribute
        return preg_replace_callback('/<img[^>]+src="([^">]+)"/i', function ($matches) use ($saasUrl) {
            $originalUrl = $matches[1];

            // Only attempt to proxy images actually hosted on the SaaS
            if (str_starts_with($originalUrl, $saasUrl)) {
                $localUrl = $this->downloadAndStoreImage($originalUrl);
                
                if ($localUrl) {
                    return str_replace($originalUrl, $localUrl, $matches[0]);
                }
            }

            return $matches[0];
        }, $html);
    }

    public function downloadAndStoreImage(string $url): ?string
    {
        try {
            $response = Http::timeout(15)->get($url);

            if ($response->successful()) {
                // Determine extension from URL, fallback to webp (our standard)
                $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'webp';
                $filename = 'cf-media/' . Str::uuid()->toString() . '.' . $extension;

                Storage::disk('public')->put($filename, $response->body());

                return Storage::disk('public')->url($filename);
            }
        } catch (Throwable $e) {
            Log::warning("Content Connector failed to proxy asset: {$url}. Error: " . $e->getMessage());
        }

        return null;
    }
}