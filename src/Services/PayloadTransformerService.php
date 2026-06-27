<?php

declare(strict_types=1);

namespace SaasHub\ContentConnector\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use SaasHub\ContentConnector\Exceptions\MappingException;

class PayloadTransformerService
{
    public function __construct(
        private readonly AssetProxyService $assetProxy
    ) {}

    public function process(array $saasPayload): void
    {
        $mappings = DB::table('cf_connector_mappings')->get();

        if ($mappings->isEmpty()) {
            throw MappingException::notConfigured();
        }

        $localTable = $mappings->first()->local_table;
        $insertData = [];
        $matchBy = [];

        foreach ($mappings as $map) {
            $value = $saasPayload[$map->saas_field] ?? null;

            if (is_null($value) && !is_null($map->default_value)) {
                $value = $map->default_value;
            }

            if (!empty($map->local_column)) {
                
                // --- ASSET PROXY INJECTION ---
                if (is_string($value)) {
                    if ($map->saas_field === 'content') {
                        $value = $this->assetProxy->localizeHtmlContent($value);
                    } elseif ($map->saas_field === 'featured_image') {
                        $localUrl = $this->assetProxy->downloadAndStoreImage($value);
                        $value = $localUrl ?: $value; // Fallback to SaaS URL if download fails
                    }
                }
                // -----------------------------

                $insertData[$map->local_column] = $value;

                if ($map->saas_field === 'slug') {
                    $matchBy[$map->local_column] = $value;
                }
            }
        }

        if (empty($matchBy)) {
            throw MappingException::missingIdentifier();
        }

        if (Schema::hasColumn($localTable, 'updated_at')) {
            $insertData['updated_at'] = now();
        }

        DB::transaction(function () use ($localTable, $matchBy, $insertData) {
            $exists = DB::table($localTable)->where($matchBy)->exists();

            if (!$exists && Schema::hasColumn($localTable, 'created_at')) {
                $insertData['created_at'] = now();
            }

            DB::table($localTable)->updateOrInsert($matchBy, $insertData);
        });
    }
}