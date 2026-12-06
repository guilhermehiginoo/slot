<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('slots', function (Blueprint $table): void {
            $table->index(['monitor_id', 'cancelled_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::table('slots', function (Blueprint $table): void {
            $table->dropIndex(['monitor_id', 'cancelled_at', 'ends_at']);
        });
    }
};
