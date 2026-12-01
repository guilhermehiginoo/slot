<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('monitor_applications', function (Blueprint $table): void {
            $table->string('rejection_reason', 500)->nullable()->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('monitor_applications', function (Blueprint $table): void {
            $table->dropColumn('rejection_reason');
        });
    }
};
