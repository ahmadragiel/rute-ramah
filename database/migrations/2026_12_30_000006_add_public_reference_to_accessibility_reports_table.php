<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accessibility_reports', function (Blueprint $table) {
            $table->uuid('public_reference')->nullable()->after('id')->unique();
        });

        DB::table('accessibility_reports')
            ->whereNull('public_reference')
            ->orderBy('id')
            ->eachById(function (object $report): void {
                DB::table('accessibility_reports')
                    ->where('id', $report->id)
                    ->update(['public_reference' => (string) Str::uuid()]);
            });
    }

    public function down(): void
    {
        Schema::table('accessibility_reports', function (Blueprint $table) {
            $table->dropUnique(['public_reference']);
            $table->dropColumn('public_reference');
        });
    }
};
