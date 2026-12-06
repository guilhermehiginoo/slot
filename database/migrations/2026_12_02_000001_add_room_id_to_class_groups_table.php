<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('class_groups', function (Blueprint $table): void {
            $table->foreignId('room_id')->nullable()->after('schedule')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('class_groups', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('room_id');
        });
    }
};
