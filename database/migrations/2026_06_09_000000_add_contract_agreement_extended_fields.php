<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('legal_requests', 'reference_id')) $table->string('reference_id')->nullable()->after('expiry_date');
            if (!Schema::hasColumn('legal_requests', 'department_company_type')) $table->string('department_company_type')->nullable()->after('company_name');
            if (!Schema::hasColumn('legal_requests', 'department_company')) $table->string('department_company')->nullable()->after('department_company_type');
            if (!Schema::hasColumn('legal_requests', 'additional_remark')) $table->longText('additional_remark')->nullable()->after('other_terms');
            if (!Schema::hasColumn('legal_requests', 'relevant_custom_fields')) $table->json('relevant_custom_fields')->nullable()->after('additional_remark');
            if (!Schema::hasColumn('legal_requests', 'job_closed_remark')) $table->longText('job_closed_remark')->nullable()->after('closed_at');
        });
    }

    public function down(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            foreach (['job_closed_remark','relevant_custom_fields','additional_remark','department_company','department_company_type','reference_id'] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) $table->dropColumn($column);
            }
        });
    }
};
