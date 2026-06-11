<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            if (Schema::hasColumn('legal_requests', 'client_id')) {
                $table->unsignedBigInteger('client_id')->nullable()->change();
            }
            if (!Schema::hasColumn('legal_requests', 'pending_client_name')) {
                $table->string('pending_client_name')->nullable()->after('client_id');
            }
            if (!Schema::hasColumn('legal_requests', 'pending_client_email')) {
                $table->string('pending_client_email')->nullable()->after('pending_client_name');
            }
            if (!Schema::hasColumn('legal_requests', 'pending_client_department')) {
                $table->string('pending_client_department')->nullable()->after('pending_client_email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('legal_requests', function (Blueprint $table) {
            foreach (['pending_client_department', 'pending_client_email', 'pending_client_name'] as $column) {
                if (Schema::hasColumn('legal_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
            if (Schema::hasColumn('legal_requests', 'client_id')) {
                $table->unsignedBigInteger('client_id')->nullable(false)->change();
            }
        });
    }
};
