<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segment_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedestrian_segment_id')->constrained('pedestrian_segments')->restrictOnDelete();
            $table->boolean('sidewalk_presence')->nullable();
            $table->string('surface_type', 50)->nullable();
            $table->decimal('width_cm', 6, 1)->nullable();
            $table->decimal('incline_percent', 5, 2)->nullable();
            $table->boolean('curb_ramp')->nullable();
            $table->boolean('tactile_paving')->nullable();
            $table->string('obstruction_status', 50)->nullable();
            $table->string('crossing_type', 50)->nullable();
            $table->text('notes')->nullable();
            $table->string('source', 50);
            $table->timestamp('observed_at');
            $table->enum('status', ['pending', 'verified', 'rejected', 'outdated'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('valid_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pedestrian_segment_id', 'status']);
            $table->index(['status', 'valid_until']);
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('segment_assessments');
    }
};
