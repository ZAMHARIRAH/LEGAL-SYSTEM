<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('legal_requests', 'dispute_case_type')) $t->string('dispute_case_type')->nullable()->after('dispute_is_court_case');
            if (!Schema::hasColumn('legal_requests', 'dispute_parent_id')) $t->unsignedBigInteger('dispute_parent_id')->nullable()->after('dispute_response_attachment_original_name');
            if (!Schema::hasColumn('legal_requests', 'dispute_related_sequence')) $t->unsignedInteger('dispute_related_sequence')->nullable()->after('dispute_parent_id');
            if (!Schema::hasColumn('legal_requests', 'dispute_relation_note')) $t->longText('dispute_relation_note')->nullable()->after('dispute_related_sequence');
        });

        try { Schema::table('legal_requests', fn (Blueprint $t) => $t->dropUnique('legal_requests_matter_id_unique')); } catch (\Throwable $e) {}
        try { Schema::table('legal_requests', fn (Blueprint $t) => $t->index('matter_id', 'legal_requests_matter_id_index')); } catch (\Throwable $e) {}
        try { Schema::table('legal_requests', fn (Blueprint $t) => $t->index('dispute_parent_id', 'legal_requests_dispute_parent_id_index')); } catch (\Throwable $e) {}
    }

    public function down(): void
    {
        Schema::table('legal_requests', function (Blueprint $t) {
            foreach (['dispute_relation_note','dispute_related_sequence','dispute_parent_id','dispute_case_type'] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) $t->dropColumn($column);
            }
        });
    }
};
