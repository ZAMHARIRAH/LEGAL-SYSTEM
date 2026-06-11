<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $table): void {
            if (!Schema::hasColumn('legal_requests', 'advisory_report_year')) {
                $table->unsignedSmallInteger('advisory_report_year')->nullable()->after('advisory_final_attachment_original_name');
            }
            if (!Schema::hasColumn('legal_requests', 'advisory_report_month')) {
                $table->unsignedTinyInteger('advisory_report_month')->nullable()->after('advisory_report_year');
            }
            if (!Schema::hasColumn('legal_requests', 'advisory_archived_at')) {
                $table->timestamp('advisory_archived_at')->nullable()->after('advisory_report_month');
            }
            if (!Schema::hasColumn('legal_requests', 'advisory_carried_forward_from_year')) {
                $table->unsignedSmallInteger('advisory_carried_forward_from_year')->nullable()->after('advisory_archived_at');
            }
        });

        DB::table('legal_requests')
            ->where('type', 'advisory')
            ->whereNull('advisory_report_year')
            ->update([
                'advisory_report_year' => DB::raw('YEAR(created_at)'),
                'advisory_report_month' => DB::raw('MONTH(created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('legal_requests', function (Blueprint $table): void {
            foreach (['advisory_carried_forward_from_year', 'advisory_archived_at', 'advisory_report_month', 'advisory_report_year'] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
