<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('legal_requests', 'date_of_agreement')) {
                $table->date('date_of_agreement')->nullable()->after('client_final_reject_remark');
            }
            if (!Schema::hasColumn('legal_requests', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('date_of_agreement');
            }
            if (!Schema::hasColumn('legal_requests', 'company_name')) {
                $table->string('company_name')->nullable()->after('expiry_date');
            }
            if (!Schema::hasColumn('legal_requests', 'contract_parties')) {
                $table->longText('contract_parties')->nullable()->after('company_name');
            }
            if (!Schema::hasColumn('legal_requests', 'agreement_name')) {
                $table->string('agreement_name')->nullable()->after('contract_parties');
            }
            if (!Schema::hasColumn('legal_requests', 'agreement_duration')) {
                $table->string('agreement_duration')->nullable()->after('agreement_name');
            }
            if (!Schema::hasColumn('legal_requests', 'contract_value')) {
                $table->decimal('contract_value', 14, 2)->nullable()->after('agreement_duration');
            }
            if (!Schema::hasColumn('legal_requests', 'other_terms')) {
                $table->longText('other_terms')->nullable()->after('contract_value');
            }
            if (!Schema::hasColumn('legal_requests', 'relevant_attachment_path')) {
                $table->string('relevant_attachment_path')->nullable()->after('other_terms');
            }
            if (!Schema::hasColumn('legal_requests', 'relevant_attachment_original_name')) {
                $table->string('relevant_attachment_original_name')->nullable()->after('relevant_attachment_path');
            }
            if (!Schema::hasColumn('legal_requests', 'closed_at')) {
                $table->timestamp('closed_at')->nullable()->after('relevant_attachment_original_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            foreach ([
                'closed_at',
                'relevant_attachment_original_name',
                'relevant_attachment_path',
                'other_terms',
                'contract_value',
                'agreement_duration',
                'agreement_name',
                'contract_parties',
                'company_name',
                'expiry_date',
                'date_of_agreement',
            ] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
