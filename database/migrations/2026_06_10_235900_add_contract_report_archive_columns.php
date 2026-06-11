<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('legal_requests', 'contract_report_year')) {
                $table->unsignedSmallInteger('contract_report_year')->nullable()->after('sla_running_started_at');
            }
            if (!Schema::hasColumn('legal_requests', 'contract_report_month')) {
                $table->unsignedTinyInteger('contract_report_month')->nullable()->after('contract_report_year');
            }
            if (!Schema::hasColumn('legal_requests', 'contract_archived_at')) {
                $table->timestamp('contract_archived_at')->nullable()->after('contract_report_month');
            }
            if (!Schema::hasColumn('legal_requests', 'contract_carried_forward_from_year')) {
                $table->unsignedSmallInteger('contract_carried_forward_from_year')->nullable()->after('contract_archived_at');
            }
        });

        DB::table('legal_requests')
            ->where('type', 'contract_agreement')
            ->whereNull('contract_report_year')
            ->update([
                'contract_report_year' => DB::raw('YEAR(created_at)'),
                'contract_report_month' => DB::raw('MONTH(created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            foreach (['contract_carried_forward_from_year', 'contract_archived_at', 'contract_report_month', 'contract_report_year'] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
