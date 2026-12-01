<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('monitor_review_receipts', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_monitor_id')->constrained('class_monitor')->cascadeOnDelete();
            $table->string('month', 7);
            $table->unique(['user_id', 'class_monitor_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_review_receipts');
    }
};
