<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedestrian_segments', function (Blueprint $table) {
            $table->id();
            $table->enum('source', ['osm', 'manual']);
            $table->enum('source_type', ['node', 'way', 'relation'])->nullable();
            $table->string('source_id', 64)->nullable();
            $table->string('name')->nullable();
            $table->string('highway_type', 50)->nullable();
            $table->jsonb('geometry_geojson');
            $table->jsonb('source_tags')->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['source', 'source_type', 'source_id'], 'pedestrian_segments_source_unique');
            $table->index(['is_active', 'highway_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedestrian_segments');
    }
};
