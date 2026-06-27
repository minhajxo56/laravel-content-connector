<?php

declare(strict_types=1);

namespace SaasHub\ContentConnector\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SchemaMapperController extends Controller
{
    public function index()
    {
        $tables = collect(Schema::getTables())->map(function ($table) {
            return is_array($table) ? $table['name'] : clone $table->name;
        })->filter(fn ($name) => !in_array($name, ['migrations', 'failed_jobs', 'password_reset_tokens', 'cf_connector_mappings', 'personal_access_tokens']))
          ->values();

        $schema = [];
        foreach ($tables as $table) {
            $schema[$table] = Schema::getColumnListing($table);
        }

        $currentMappings = DB::table('cf_connector_mappings')->get()->keyBy('saas_field');

        return view('content-connector::mapper', [
            'tables' => $tables,
            'schema' => $schema,
            'currentMappings' => $currentMappings,
            'requiredFields' => [
                'title' => 'Article Title',
                'slug' => 'URL Slug',
                'content' => 'HTML Content',
                'featured_image' => 'Featured Image URL',
                'published_at' => 'Publish Date',
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mappings' => ['required', 'array'],
            'mappings.*.saas_field' => ['required', 'string'],
            'mappings.*.local_table' => ['required', 'string'],
            'mappings.*.local_column' => ['nullable', 'string'],
            'mappings.*.default_value' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated) {
            DB::table('cf_connector_mappings')->truncate();
            
            foreach ($validated['mappings'] as $mapping) {
                DB::table('cf_connector_mappings')->insert([
                    'saas_field' => $mapping['saas_field'],
                    'local_table' => $mapping['local_table'],
                    'local_column' => $mapping['local_column'] ?: null,
                    'default_value' => $mapping['default_value'] ?: null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json(['message' => 'Integration configuration saved successfully.']);
    }
}