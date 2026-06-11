<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('advisory_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('legal_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('log_type')->default('consultation_update');
            $t->longText('remark')->nullable();
            $t->string('risk_level')->nullable();
            $t->string('attachment_path')->nullable();
            $t->string('attachment_original_name')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisory_logs');
    }
};
