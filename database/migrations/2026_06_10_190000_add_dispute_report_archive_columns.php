<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('legal_requests', 'dispute_report_year')) $t->unsignedSmallInteger('dispute_report_year')->nullable()->after('dispute_related_sequence');
            if (!Schema::hasColumn('legal_requests', 'dispute_report_month')) $t->unsignedTinyInteger('dispute_report_month')->nullable()->after('dispute_report_year');
            if (!Schema::hasColumn('legal_requests', 'dispute_archived_at')) $t->timestamp('dispute_archived_at')->nullable()->after('dispute_report_month');
            if (!Schema::hasColumn('legal_requests', 'dispute_carried_forward_from_year')) $t->unsignedSmallInteger('dispute_carried_forward_from_year')->nullable()->after('dispute_archived_at');
        });

        try { Schema::table('legal_requests', fn (Blueprint $t) => $t->index(['type','dispute_report_year','dispute_report_month'], 'legal_requests_dispute_report_index')); } catch (\Throwable $e) {}
    }

    public function down(): void
    {
        try { Schema::table('legal_requests', fn (Blueprint $t) => $t->dropIndex('legal_requests_dispute_report_index')); } catch (\Throwable $e) {}
        Schema::table('legal_requests', function (Blueprint $t) {
            foreach (['dispute_carried_forward_from_year','dispute_archived_at','dispute_report_month','dispute_report_year'] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) $t->dropColumn($column);
            }
        });
    }
};
