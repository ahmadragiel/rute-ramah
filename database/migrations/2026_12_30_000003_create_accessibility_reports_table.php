<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accessibility_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedestrian_segment_id')->nullable()->constrained('pedestrian_segments')->restrictOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('category', [
                'blocked_sidewalk',
                'damaged_surface',
                'missing_ramp',
                'dangerous_crossing',
                'missing_tactile_paving',
                'other',
            ]);
            $table->text('description');
            $table->timestamp('observed_at');
            $table->enum('status', ['pending', 'verified', 'rejected', 'resolved', 'outdated'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pedestrian_segment_id', 'status']);
            $table->index(['status', 'category']);
            $table->index(['latitude', 'longitude']);
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accessibility_reports');
    }
};
