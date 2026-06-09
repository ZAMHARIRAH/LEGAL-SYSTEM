<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('legal_requests', 'dispute_parties')) $t->longText('dispute_parties')->nullable()->after('advisory_final_attachment_original_name');
            if (!Schema::hasColumn('legal_requests', 'dispute_date_received')) $t->date('dispute_date_received')->nullable()->after('dispute_parties');
            if (!Schema::hasColumn('legal_requests', 'dispute_summary')) $t->longText('dispute_summary')->nullable()->after('dispute_date_received');
            if (!Schema::hasColumn('legal_requests', 'dispute_remark')) $t->longText('dispute_remark')->nullable()->after('dispute_summary');
            if (!Schema::hasColumn('legal_requests', 'dispute_attachment_path')) $t->string('dispute_attachment_path')->nullable()->after('dispute_remark');
            if (!Schema::hasColumn('legal_requests', 'dispute_attachment_original_name')) $t->string('dispute_attachment_original_name')->nullable()->after('dispute_attachment_path');
            if (!Schema::hasColumn('legal_requests', 'dispute_is_court_case')) $t->boolean('dispute_is_court_case')->default(false)->after('dispute_attachment_original_name');
            if (!Schema::hasColumn('legal_requests', 'dispute_court_case_number')) $t->string('dispute_court_case_number')->nullable()->after('dispute_is_court_case');
            if (!Schema::hasColumn('legal_requests', 'dispute_court_status')) $t->string('dispute_court_status')->nullable()->after('dispute_court_case_number');
            if (!Schema::hasColumn('legal_requests', 'dispute_court_type')) $t->string('dispute_court_type')->nullable()->after('dispute_court_status');
            if (!Schema::hasColumn('legal_requests', 'dispute_court_type_custom')) $t->string('dispute_court_type_custom')->nullable()->after('dispute_court_type');
            if (!Schema::hasColumn('legal_requests', 'dispute_limitation_mode')) $t->string('dispute_limitation_mode')->nullable()->after('dispute_court_type_custom');
            if (!Schema::hasColumn('legal_requests', 'dispute_limitation_start_date')) $t->date('dispute_limitation_start_date')->nullable()->after('dispute_limitation_mode');
            if (!Schema::hasColumn('legal_requests', 'dispute_limitation_due_date')) $t->date('dispute_limitation_due_date')->nullable()->after('dispute_limitation_start_date');
            if (!Schema::hasColumn('legal_requests', 'dispute_response_attachment_path')) $t->string('dispute_response_attachment_path')->nullable()->after('dispute_limitation_due_date');
            if (!Schema::hasColumn('legal_requests', 'dispute_response_attachment_original_name')) $t->string('dispute_response_attachment_original_name')->nullable()->after('dispute_response_attachment_path');
        });

        Schema::create('dispute_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('log_type')->default('remark');
            $t->string('court_status')->nullable();
            $t->date('log_date')->nullable();
            $t->longText('remark')->nullable();
            $t->string('attachment_path')->nullable();
            $t->string('attachment_original_name')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_logs');
        Schema::table('legal_requests', function (Blueprint $t) {
            foreach ([
                'dispute_response_attachment_original_name','dispute_response_attachment_path','dispute_limitation_due_date',
                'dispute_limitation_start_date','dispute_limitation_mode','dispute_court_type_custom','dispute_court_type',
                'dispute_court_status','dispute_court_case_number','dispute_is_court_case','dispute_attachment_original_name',
                'dispute_attachment_path','dispute_remark','dispute_summary','dispute_date_received','dispute_parties'
            ] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) $t->dropColumn($column);
            }
        });
    }
};
