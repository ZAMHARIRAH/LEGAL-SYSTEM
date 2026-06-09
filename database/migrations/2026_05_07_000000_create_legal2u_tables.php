<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('public_holidays', function (Blueprint $t) {
            $t->id();
            $t->date('holiday_date')->unique();
            $t->string('name');
            $t->longText('remark')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('legal_requests', function (Blueprint $t) {
            $t->id();
            $t->string('matter_id')->unique();
            $t->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $t->string('type');
            $t->longText('description');
            $t->longText('clause_remark')->nullable();
            $t->string('deadline_urgency')->nullable();
            $t->string('status')->default('submitted');
            $t->string('coo_status')->default('pending');
            $t->longText('coo_reject_remark')->nullable();
            $t->boolean('clause_locked')->default(false);
            $t->longText('current_admin_clause_remark')->nullable();
            $t->timestamp('current_admin_clause_saved_at')->nullable();
            $t->string('internal_status')->nullable();
            $t->longText('internal_reject_remark')->nullable();
            $t->string('client_final_status')->nullable();
            $t->longText('client_final_reject_remark')->nullable();
            $t->date('expiry_date')->nullable();
            $t->string('company_name')->nullable();
            $t->longText('contract_parties')->nullable();
            $t->string('agreement_name')->nullable();
            $t->string('agreement_duration')->nullable();
            $t->decimal('contract_value', 14, 2)->nullable();
            $t->longText('other_terms')->nullable();
            $t->string('relevant_attachment_path')->nullable();
            $t->string('relevant_attachment_original_name')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->unsignedInteger('sla_target_business_days')->default(14);
            $t->unsignedInteger('sla_total_business_days')->default(0);
            $t->unsignedInteger('sla_cycle')->default(1);
            $t->timestamp('sla_running_started_at')->nullable();
            $t->timestamps();
        });

        Schema::create('request_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->string('uploaded_by')->nullable();
            $t->string('label')->nullable();
            $t->string('original_name');
            $t->string('path');
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('size')->nullable();
            $t->timestamps();
        });

        Schema::create('clause_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('role');
            $t->string('type');
            $t->longText('content');
            $t->string('attachment_path')->nullable();
            $t->string('attachment_original_name')->nullable();
            $t->timestamps();
        });

        Schema::create('info_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->longText('message');
            $t->string('attachment_path')->nullable();
            $t->string('attachment_original_name')->nullable();
            $t->string('status')->default('pending');
            $t->longText('client_reply')->nullable();
            $t->string('client_attachment_path')->nullable();
            $t->string('client_attachment_original_name')->nullable();
            $t->timestamp('replied_at')->nullable();
            $t->timestamps();
        });

        Schema::create('final_drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('original_name');
            $t->string('path');
            $t->longText('remark')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->unsignedInteger('sla_cycle')->default(1);
            $t->timestamp('sla_started_at')->nullable();
            $t->timestamp('sla_stopped_at')->nullable();
            $t->unsignedInteger('sla_business_days_used')->default(0);
            $t->string('client_status')->default('pending');
            $t->longText('client_reject_remark')->nullable();
            $t->timestamp('client_responded_at')->nullable();
            $t->timestamps();
        });

        Schema::create('faircopies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('original_name');
            $t->string('path');
            $t->timestamps();
        });

        Schema::create('duly_stamps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('original_name');
            $t->string('path');
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('obligations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('contract_ref')->unique();
            $t->string('company_name');
            $t->date('expiry_date');
            $t->string('status')->default('active');
            $t->integer('last_reminded_days')->nullable();
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_request_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->longText('message');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('email_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->nullable()->constrained()->nullOnDelete();
            $t->string('recipient_email');
            $t->string('subject');
            $t->longText('body');
            $t->string('status')->default('logged');
            $t->longText('error')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['email_logs','notifications','obligations','duly_stamps','faircopies','final_drafts','info_requests','clause_logs','request_attachments','legal_requests','public_holidays'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
