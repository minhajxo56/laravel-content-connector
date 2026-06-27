<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cf_connector_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('saas_field')->unique(); 
            $table->string('local_table');
            $table->string('local_column')->nullable(); 
            $table->string('default_value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cf_connector_mappings');
    }
};