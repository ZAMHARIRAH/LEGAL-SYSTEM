<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('legal_requests', 'advisory_category')) $t->string('advisory_category')->nullable()->after('deadline_urgency');
            if (!Schema::hasColumn('legal_requests', 'advisory_other_category')) $t->longText('advisory_other_category')->nullable()->after('advisory_category');
            if (!Schema::hasColumn('legal_requests', 'advisory_category_locked')) $t->boolean('advisory_category_locked')->default(false)->after('advisory_other_category');
            if (!Schema::hasColumn('legal_requests', 'consultation_remark')) $t->longText('consultation_remark')->nullable()->after('advisory_category_locked');
            if (!Schema::hasColumn('legal_requests', 'consultation_attachment_path')) $t->string('consultation_attachment_path')->nullable()->after('consultation_remark');
            if (!Schema::hasColumn('legal_requests', 'consultation_attachment_original_name')) $t->string('consultation_attachment_original_name')->nullable()->after('consultation_attachment_path');
            if (!Schema::hasColumn('legal_requests', 'risk_level')) $t->string('risk_level')->nullable()->after('consultation_attachment_original_name');
            if (!Schema::hasColumn('legal_requests', 'advisory_final_attachment_path')) $t->string('advisory_final_attachment_path')->nullable()->after('risk_level');
            if (!Schema::hasColumn('legal_requests', 'advisory_final_attachment_original_name')) $t->string('advisory_final_attachment_original_name')->nullable()->after('advisory_final_attachment_path');
        });
    }

    public function down(): void
    {
        Schema::table('legal_requests', function (Blueprint $t) {
            foreach ([
                'advisory_final_attachment_original_name','advisory_final_attachment_path','risk_level',
                'consultation_attachment_original_name','consultation_attachment_path','consultation_remark',
                'advisory_category_locked','advisory_other_category','advisory_category'
            ] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) $t->dropColumn($column);
            }
        });
    }
};
