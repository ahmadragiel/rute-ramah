<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedestrian_segments', function (Blueprint $table) {
            $table->string('feature_classification', 32)->nullable();
            $table->decimal('bbox_min_lng', 10, 7)->nullable();
            $table->decimal('bbox_min_lat', 9, 7)->nullable();
            $table->decimal('bbox_max_lng', 10, 7)->nullable();
            $table->decimal('bbox_max_lat', 9, 7)->nullable();

            $table->index(['is_active', 'source', 'feature_classification'], 'pedestrian_segments_osm_classification_index');
        });
    }

    public function down(): void
    {
        Schema::table('pedestrian_segments', function (Blueprint $table) {
            $table->dropIndex('pedestrian_segments_osm_classification_index');
            $table->dropColumn([
                'feature_classification',
                'bbox_min_lng',
                'bbox_min_lat',
                'bbox_max_lng',
                'bbox_max_lat',
            ]);
        });
    }
};
