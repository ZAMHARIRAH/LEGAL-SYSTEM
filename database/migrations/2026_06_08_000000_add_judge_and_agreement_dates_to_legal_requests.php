<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('legal_requests', 'date_of_agreement')) {
                $t->date('date_of_agreement')->nullable()->after('client_final_reject_remark');
            }
            if (!Schema::hasColumn('legal_requests', 'dispute_judge_name')) {
                $t->string('dispute_judge_name')->nullable()->after('dispute_court_case_number');
            }
        });

        Schema::table('dispute_logs', function (Blueprint $t) {
            if (!Schema::hasColumn('dispute_logs', 'judge_name')) {
                $t->string('judge_name')->nullable()->after('court_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dispute_logs', function (Blueprint $t) {
            if (Schema::hasColumn('dispute_logs', 'judge_name')) $t->dropColumn('judge_name');
        });
        Schema::table('legal_requests', function (Blueprint $t) {
            if (Schema::hasColumn('legal_requests', 'dispute_judge_name')) $t->dropColumn('dispute_judge_name');
            if (Schema::hasColumn('legal_requests', 'date_of_agreement')) $t->dropColumn('date_of_agreement');
        });
    }
};
