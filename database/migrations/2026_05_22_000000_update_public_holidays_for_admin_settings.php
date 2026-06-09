<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('public_holidays', function (Blueprint $table) {
            if (!Schema::hasColumn('public_holidays', 'remark')) {
                $table->longText('remark')->nullable()->after('name');
            }
            if (!Schema::hasColumn('public_holidays', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('remark')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('public_holidays', function (Blueprint $table) {
            if (Schema::hasColumn('public_holidays', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('public_holidays', 'remark')) {
                $table->dropColumn('remark');
            }
        });
    }
};
